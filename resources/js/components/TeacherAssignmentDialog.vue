<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { GraduationCap, History, Plus } from '@lucide/vue';
import { useInitials } from '@/composables/useInitials';
import FormErrors from '@/components/FormErrors.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogClose,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { store, update, status } from '@/routes/assignments';
import type { TeacherAssignmentRecord } from '@/types/assignments';

const props = defineProps<{
    teacherId: number;
    teacherName: string;
    teacherActive: boolean;
    assignments: TeacherAssignmentRecord[];
    strands: { id: number; code: string; name: string; is_active?: boolean }[];
    sections: { id: number; name: string }[];
    schoolYears: { id: number; name: string }[];
}>();
const open = ref(false);
const activeTab = ref('current');
const { getInitials } = useInitials();
const replacing = ref<number | null>(null);
const form = useForm({
    teacher_id: props.teacherId,
    strand_id: '' as number | string,
    school_year: '',
    grade_level: '' as number | string,
    section: '',
    is_active: true,
});
const endForm = useForm({ is_active: false });
const groups = computed(() => [
    {
        value: 'current',
        title: 'Current assignments',
        records: props.assignments.filter((assignment) => assignment.is_active),
    },
    {
        value: 'history',
        title: 'Assignment history',
        records: props.assignments.filter(
            (assignment) => !assignment.is_active,
        ),
    },
]);
function prepare(assignment?: TeacherAssignmentRecord) {
    form.reset();
    form.clearErrors();
    replacing.value = assignment?.id ?? null;
    form.strand_id = assignment?.strand_id ?? '';
    form.school_year =
        assignment?.school_year ?? props.schoolYears[0]?.name ?? '';
    form.grade_level = assignment?.grade_level ?? '';
    form.section = assignment?.section ?? '';
}
watch(open, (isOpen) => {
    if (isOpen) {
        prepare();
        endForm.clearErrors();
        activeTab.value = 'current';
    }
});
function save() {
    if (form.processing) return;
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            prepare();
            activeTab.value = 'current';
        },
    };
    if (replacing.value) form.put(update.url(replacing.value), options);
    else form.post(store.url(), options);
}
function endAssignment(assignment: TeacherAssignmentRecord) {
    if (endForm.processing) return;
    endForm.patch(status.url(assignment.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (replacing.value === assignment.id) prepare();
        },
    });
}
function date(value: string | null) {
    return value
        ? new Date(value).toLocaleDateString('en-PH', {
              timeZone: 'Asia/Manila',
              dateStyle: 'medium',
          })
        : 'Not recorded';
}
</script>
<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child>
            <Button
                size="sm"
                variant="outline"
                :aria-label="`Assign ${teacherName}`"
                >Assign</Button
            >
        </DialogTrigger>
        <DialogContent
            class="flex max-h-[90dvh] max-w-[calc(100vw_-_2rem)] flex-col gap-0 overflow-hidden p-0 sm:max-w-5xl"
        >
            <DialogHeader
                class="shrink-0 border-b px-5 py-5 text-left sm:px-6 dark:border-slate-800"
            >
                <div class="flex items-center gap-3 pr-6">
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-sm font-semibold text-[#185b94] dark:bg-blue-950 dark:text-blue-300"
                        aria-hidden="true"
                        >{{ getInitials(teacherName) }}</span
                    >
                    <div class="min-w-0">
                        <DialogTitle class="text-lg">{{
                            teacherName
                        }}</DialogTitle>
                        <DialogDescription class="mt-1"
                            >Manage teaching assignments and review previous
                            placements.</DialogDescription
                        >
                    </div>
                </div>
            </DialogHeader>
            <div
                class="grid min-h-0 flex-auto overflow-y-auto lg:h-[500px] lg:grid-cols-[320px_minmax(0,1fr)] lg:overflow-hidden"
            >
                <section
                    class="bg-slate-50 p-5 lg:overflow-y-auto dark:bg-slate-900/50"
                    aria-labelledby="assignment-form-title"
                >
                    <div class="mb-5">
                        <h3 id="assignment-form-title" class="font-semibold">
                            {{
                                replacing
                                    ? 'Change assignment'
                                    : 'New assignment'
                            }}
                        </h3>
                        <p
                            class="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-400"
                        >
                            {{
                                replacing
                                    ? 'Choose the new placement. The current one will move to history.'
                                    : 'Choose where this teacher will teach.'
                            }}
                        </p>
                    </div>
                    <p
                        v-if="!teacherActive"
                        class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200"
                    >
                        Activate this teacher’s account before adding or
                        changing assignments.
                    </p>
                    <form class="grid gap-5" @submit.prevent="save">
                        <FormErrors :errors="form.errors" />
                        <fieldset
                            :disabled="
                                form.processing ||
                                endForm.processing ||
                                !teacherActive
                            "
                            class="grid min-w-0 gap-4 sm:grid-cols-2 lg:grid-cols-1"
                        >
                            <div>
                                <label
                                    :for="`strand-${teacherId}`"
                                    class="school-label"
                                    >Strand</label
                                >
                                <select
                                    :id="`strand-${teacherId}`"
                                    v-model="form.strand_id"
                                    class="school-input bg-white dark:bg-slate-950"
                                    required
                                >
                                    <option value="">Choose a strand</option>
                                    <option
                                        v-for="strand in strands.filter(
                                            (item) => item.is_active !== false,
                                        )"
                                        :key="strand.id"
                                        :value="strand.id"
                                    >
                                        {{ strand.code }} — {{ strand.name }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label
                                    :for="`year-${teacherId}`"
                                    class="school-label"
                                    >School year</label
                                >
                                <select
                                    :id="`year-${teacherId}`"
                                    v-model="form.school_year"
                                    class="school-input bg-white dark:bg-slate-950"
                                    required
                                >
                                    <option value="">
                                        Choose a school year
                                    </option>
                                    <option
                                        v-for="year in schoolYears"
                                        :key="year.id"
                                        :value="year.name"
                                    >
                                        {{ year.name }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label
                                    :for="`grade-${teacherId}`"
                                    class="school-label"
                                    >Grade</label
                                >
                                <select
                                    :id="`grade-${teacherId}`"
                                    v-model="form.grade_level"
                                    class="school-input bg-white dark:bg-slate-950"
                                >
                                    <option value="">Both grades</option>
                                    <option :value="11">Grade 11</option>
                                    <option :value="12">Grade 12</option>
                                </select>
                            </div>
                            <div>
                                <label
                                    :for="`section-${teacherId}`"
                                    class="school-label"
                                    >Section</label
                                >
                                <select
                                    :id="`section-${teacherId}`"
                                    v-model="form.section"
                                    class="school-input bg-white dark:bg-slate-950"
                                >
                                    <option value="">All sections</option>
                                    <option
                                        v-for="section in sections"
                                        :key="section.id"
                                        :value="section.name"
                                    >
                                        {{ section.name }}
                                    </option>
                                </select>
                            </div>
                        </fieldset>
                        <div
                            class="flex flex-col gap-2 border-t border-slate-200 pt-4 dark:border-slate-800"
                        >
                            <Button
                                type="submit"
                                :disabled="
                                    !teacherActive ||
                                    form.processing ||
                                    endForm.processing
                                "
                                class="w-full bg-[#185b94] text-white hover:bg-[#104675]"
                                >{{
                                    form.processing
                                        ? 'Saving…'
                                        : replacing
                                          ? 'Save new assignment'
                                          : 'Assign teacher'
                                }}</Button
                            >
                            <Button
                                v-if="replacing"
                                type="button"
                                variant="outline"
                                :disabled="form.processing"
                                @click="prepare()"
                                >Cancel change</Button
                            >
                        </div>
                    </form>
                </section>
                <TabsRoot
                    v-model="activeTab"
                    class="flex flex-col border-t lg:min-h-0 lg:border-t-0 lg:border-l dark:border-slate-800"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4 dark:border-slate-800"
                    >
                        <TabsList
                            class="flex gap-1 rounded-lg bg-slate-100 p-1 dark:bg-slate-900"
                            aria-label="Teacher assignment records"
                        >
                            <TabsTrigger
                                v-for="group in groups"
                                :key="group.value"
                                :value="group.value"
                                class="flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-slate-500 outline-none focus-visible:ring-2 focus-visible:ring-blue-500 data-[state=active]:bg-white data-[state=active]:text-[#185b94] data-[state=active]:shadow-xs dark:text-slate-400 dark:data-[state=active]:bg-slate-800 dark:data-[state=active]:text-blue-300"
                            >
                                {{
                                    group.value === 'current'
                                        ? 'Current'
                                        : 'History'
                                }}
                                <span
                                    class="rounded-md bg-slate-200/70 px-1.5 py-0.5 text-[11px] tabular-nums dark:bg-slate-700"
                                    >{{ group.records.length }}</span
                                >
                            </TabsTrigger>
                        </TabsList>
                        <Button
                            v-if="replacing"
                            size="sm"
                            variant="ghost"
                            :disabled="form.processing"
                            @click="prepare()"
                            ><Plus class="size-4" aria-hidden="true" />New
                            assignment</Button
                        >
                    </div>
                    <FormErrors class="px-5 pt-4" :errors="endForm.errors" />
                    <TabsContent
                        v-for="group in groups"
                        :key="group.value"
                        :value="group.value"
                        class="flex-1 p-5 outline-none lg:min-h-0 lg:overflow-y-auto"
                    >
                        <div
                            v-if="!group.records.length"
                            class="flex min-h-64 flex-col items-center justify-center gap-3 px-4 text-center"
                        >
                            <span
                                class="flex size-12 items-center justify-center rounded-full bg-slate-50 text-slate-400 dark:bg-slate-900"
                                ><component
                                    :is="
                                        group.value === 'current'
                                            ? GraduationCap
                                            : History
                                    "
                                    class="size-6"
                                    aria-hidden="true"
                            /></span>
                            <h3 class="text-sm font-semibold">
                                {{
                                    group.value === 'current'
                                        ? 'No current assignments'
                                        : 'No past assignments yet'
                                }}
                            </h3>
                            <p
                                class="max-w-64 text-sm leading-6 text-slate-500 dark:text-slate-400"
                            >
                                {{
                                    group.value === 'current'
                                        ? 'Use the form to add this teacher’s first placement.'
                                        : 'Previous placements will appear here when an assignment is changed or ended.'
                                }}
                            </p>
                        </div>
                        <ul v-else class="grid gap-3">
                            <li
                                v-for="assignment in group.records"
                                :key="assignment.id"
                                class="rounded-lg border p-4"
                                :class="
                                    replacing === assignment.id
                                        ? 'border-blue-300 bg-blue-50/50 dark:border-blue-800 dark:bg-blue-950/30'
                                        : 'border-slate-200 dark:border-slate-800'
                                "
                            >
                                <div
                                    class="flex items-start justify-between gap-3"
                                >
                                    <div class="min-w-0">
                                        <p class="font-semibold">
                                            {{ assignment.strand.code }}
                                        </p>
                                        <p
                                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                                        >
                                            {{
                                                assignment.grade_level
                                                    ? `Grade ${assignment.grade_level}`
                                                    : 'Both grades'
                                            }}
                                            ·
                                            {{
                                                assignment.section
                                                    ? `Section ${assignment.section}`
                                                    : 'All sections'
                                            }}
                                        </p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-full px-2 py-1 text-xs"
                                        :class="
                                            assignment.is_active
                                                ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300'
                                                : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'
                                        "
                                        >{{
                                            assignment.is_active
                                                ? 'Current'
                                                : 'Ended'
                                        }}</span
                                    >
                                </div>
                                <div
                                    class="mt-4 flex flex-wrap justify-between gap-2 text-xs text-slate-500 dark:text-slate-400"
                                >
                                    <span>{{ assignment.school_year }}</span
                                    ><span
                                        >{{ assignment.evaluations_count }}
                                        {{
                                            assignment.evaluations_count === 1
                                                ? 'evaluation'
                                                : 'evaluations'
                                        }}</span
                                    >
                                </div>
                                <p
                                    class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400"
                                >
                                    Assigned {{ date(assignment.created_at)
                                    }}<template v-if="!assignment.is_active">
                                        · Ended
                                        {{
                                            date(assignment.ended_at)
                                        }}</template
                                    >
                                </p>
                                <div
                                    v-if="assignment.is_active"
                                    class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3 dark:border-slate-800"
                                >
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        :disabled="
                                            !teacherActive ||
                                            form.processing ||
                                            endForm.processing
                                        "
                                        @click="prepare(assignment)"
                                        >Change assignment</Button
                                    >
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        :disabled="
                                            form.processing ||
                                            endForm.processing
                                        "
                                        @click="endAssignment(assignment)"
                                        >End assignment</Button
                                    >
                                </div>
                            </li>
                        </ul>
                    </TabsContent>
                </TabsRoot>
            </div>
            <div
                class="flex shrink-0 items-center justify-between gap-3 border-t px-5 py-3 dark:border-slate-800"
            >
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Past evaluations retain their original placement.
                </p>
                <DialogClose as-child
                    ><Button variant="outline">Done</Button></DialogClose
                >
            </div>
        </DialogContent>
    </Dialog>
</template>
