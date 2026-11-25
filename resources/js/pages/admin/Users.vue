<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import SchoolPage from '@/components/SchoolPage.vue';
import TeacherAssignmentDialog from '@/components/TeacherAssignmentDialog.vue';
import StudentAssignmentDialog from '@/components/StudentAssignmentDialog.vue';
import type {
    TeacherAssignmentRecord,
    StudentAssignmentHistoryRecord,
} from '@/types/assignments';
import SchoolRecordManager from '@/components/SchoolRecordManager.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { approve, index, store, update } from '@/routes/users';
import type { Field, PageLink, RecordData } from '@/types/school';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Administration' },
            { title: 'User Management', href: index() },
        ],
    },
});
const props = defineProps<{
    users: {
        data: (RecordData & {
            assignments?: TeacherAssignmentRecord[];
            student_assignment_history?: StudentAssignmentHistoryRecord[];
        })[];
        links: PageLink[];
    };
    canManageUsers: boolean;
    canManageAssignments: boolean;
    strands: { id: number; name: string; code: string }[];
    filters: { q?: string };
    sections: { id: number; name: string }[];
    schoolYears: { id: number; name: string }[];
}>();
const approval = useForm({});
const approvingUserId = ref<number | null>(null);
const records = computed(() =>
    props.users.data.map((user) => ({
        ...user,
        approval_status: user.is_approved ? 'Approved' : 'Pending',
        enrollment:
            user.role === 'Teacher' && user.assignments
                ? user.assignments
                      .filter((assignment) => assignment.is_active)
                      .map((assignment) =>
                          [
                              assignment.strand.code,
                              assignment.section ?? 'All sections',
                              assignment.school_year,
                          ].join(' · '),
                      )
                      .join('; ')
                : [
                      props.strands.find(
                          (strand) => strand.id === user.strand_id,
                      )?.code,
                      user.grade_level ? `Grade ${user.grade_level}` : null,
                      user.section,
                      user.school_year,
                  ]
                      .filter(Boolean)
                      .join(' · '),
    })),
);

function assignmentsFor(id: number): TeacherAssignmentRecord[] {
    return props.users.data.find((user) => user.id === id)?.assignments ?? [];
}

function studentHistoryFor(id: number): StudentAssignmentHistoryRecord[] {
    return (
        props.users.data.find((user) => user.id === id)
            ?.student_assignment_history ?? []
    );
}

function approveUser(id: number) {
    if (approval.processing) {
        return;
    }

    approvingUserId.value = id;
    approval.patch(approve.url(id), {
        preserveScroll: true,
        onFinish: () => {
            approvingUserId.value = null;
        },
    });
}

const fields = computed<Field[]>(() => [
    {
        key: 'role',
        label: 'Role',
        type: 'select',
        required: true,
        options: ['Admin', 'Teacher', 'Student'].map((value) => ({
            value,
            label: value,
        })),
    },
    { key: 'school_id', label: 'Student or employee ID' },
    { key: 'name', label: 'Full name', required: true },
    { key: 'email', label: 'Email address', type: 'email', required: true },
    {
        key: 'mobile',
        label: 'Mobile number',
        hint: 'Philippine format: +639171234567.',
    },
    {
        key: 'password',
        label: 'Password',
        type: 'password',
        required: true,
        hint: 'At least 8 characters. Leave blank when editing to keep the current password.',
    },
    {
        key: 'password_confirmation',
        label: 'Confirm password',
        type: 'password',
    },
    {
        key: 'is_active',
        label: 'Active account',
        type: 'hidden',
        default: true,
    },
    {
        key: 'email_verified',
        label: 'Email verified',
        type: 'hidden',
        default: true,
    },
]);
</script>
<template>
    <SchoolPage
        title="User Management"
        description="Review pending registrations, approve school accounts, and manage access and enrollment."
        ><SchoolRecordManager
            :fields="fields"
            :read-only="!canManageUsers"
            :records="records"
            :links="users.links"
            :columns="[
                { key: 'name', label: 'Name' },
                { key: 'email', label: 'Email' },
                { key: 'role', label: 'Role' },
                { key: 'enrollment', label: 'School details' },
                { key: 'approval_status', label: 'Approval' },
                { key: 'is_active', label: 'Status' },
            ]"
            :store-url="store.url()"
            :update-url="(id) => update.url(id)"
            :search-url="index.url()"
            :initial-search="filters.q"
            noun="user"
            single-column
            profile-photo
        >
            <template #actions="{ record }">
                <Button
                    v-if="canManageUsers && !record.is_approved"
                    size="sm"
                    :disabled="approval.processing"
                    :aria-label="`Approve ${record.name}`"
                    @click="approveUser(record.id)"
                >
                    {{
                        approvingUserId === record.id
                            ? 'Approving...'
                            : 'Approve'
                    }}
                </Button>
                <StudentAssignmentDialog
                    v-if="canManageUsers && record.role === 'Student'"
                    :student="record"
                    :history="studentHistoryFor(record.id)"
                    :strands="strands"
                    :sections="sections"
                    :school-years="schoolYears"
                />
                <TeacherAssignmentDialog
                    v-if="canManageAssignments && record.role === 'Teacher'"
                    :teacher-id="record.id"
                    :teacher-name="String(record.name)"
                    :teacher-active="Boolean(record.is_active)"
                    :assignments="assignmentsFor(record.id)"
                    :strands="strands"
                    :sections="sections"
                    :school-years="schoolYears"
                />
            </template>
        </SchoolRecordManager>
    </SchoolPage>
</template>
