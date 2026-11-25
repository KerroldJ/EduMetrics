<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { TabsContent, TabsList, TabsRoot, TabsTrigger } from 'reka-ui';
import { GraduationCap, History } from '@lucide/vue';
import FormErrors from '@/components/FormErrors.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { useInitials } from '@/composables/useInitials';
import { update } from '@/routes/users/enrollment';
import type { StudentAssignmentHistoryRecord } from '@/types/assignments';
import type { RecordData } from '@/types/school';

const props = defineProps<{
    student: RecordData;
    history: StudentAssignmentHistoryRecord[];
    strands: { id: number; code: string; name: string; is_active?: boolean }[];
    sections: { id: number; name: string }[];
    schoolYears: { id: number; name: string }[];
}>();
const open = ref(false);
const activeTab = ref('current');
const { getInitials } = useInitials();
const hasPlacement = computed(() =>
    ['strand_id', 'school_year', 'grade_level', 'section'].some(
        (key) =>
            props.student[key] !== null &&
            props.student[key] !== undefined &&
            props.student[key] !== '',
    ),
);
const currentStrand = computed(() =>
    props.strands.find(
        (strand) => strand.id === Number(props.student.strand_id),
    ),
);
const form = useForm({
    action: 'move' as 'move' | 'correct',
    strand_id: '' as number | string,
    school_year: '',
    grade_level: '' as number | string,
    section: '',
});
function prepare(action: 'move' | 'correct' = 'move') {
    form.clearErrors();
    form.action = action;
    form.strand_id = props.student.strand_id
        ? Number(props.student.strand_id)
        : '';
    form.school_year = String(
        props.student.school_year ?? props.schoolYears[0]?.name ?? '',
    );
    form.grade_level = props.student.grade_level
        ? Number(props.student.grade_level)
        : '';
    form.section = String(props.student.section ?? '');
}
watch(open, (isOpen) => {
    if (!isOpen) return;
    prepare();
    activeTab.value = 'current';
});
function save() {
    if (form.processing) return;
    const action = form.action;
    form.patch(update.url(props.student.id), {
        preserveScroll: true,
        onSuccess: () => {
            prepare(action);
            activeTab.value = 'current';
        },
    });
}
function date(value: unknown) {
    return typeof value === 'string'
        ? new Date(value).toLocaleDateString('en-PH', {
              timeZone: 'Asia/Manila',
              dateStyle: 'medium',
          })
        : '';
}
</script>
<template>
    <Dialog v-model:open="open">
        <DialogTrigger as-child
            ><Button
                size="sm"
                variant="outline"
                :aria-label="`Assign ${student.name}`"
                >Assign</Button
            ></DialogTrigger
        >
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
                        >{{ getInitials(String(student.name)) }}</span
                    >
                    <div class="min-w-0">
                        <DialogTitle class="text-lg">{{
                            student.name
                        }}</DialogTitle
                        ><DialogDescription class="mt-1"
                            >Manage the current assignment and review previous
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
                    aria-labelledby="student-assignment-form-title"
                >
                    <h3
                        id="student-assignment-form-title"
                        class="font-semibold"
                    >
                        {{
                            form.action === 'correct'
                                ? 'Correct assignment'
                                : hasPlacement
                                  ? 'Move assignment'
                                  : 'New assignment'
                        }}
                    </h3>
                    <p
                        class="mt-1 mb-5 text-sm leading-6 text-slate-500 dark:text-slate-400"
                    >
                        {{
                            form.action === 'correct'
                                ? 'Fix a mistake in the current placement without adding a move to history.'
                                : hasPlacement
                                  ? 'Save a new placement and keep the current one in history.'
                                  : 'Choose this student’s strand, school year, grade, and section.'
                        }}
                    </p>
                    <form class="grid gap-5" @submit.prevent="save">
                        <FormErrors :errors="form.errors" />
                        <fieldset
                            :disabled="form.processing"
                            class="grid min-w-0 gap-4 sm:grid-cols-2 lg:grid-cols-1"
                        >
                            <div>
                                <label
                                    :for="`student-strand-${student.id}`"
                                    class="school-label"
                                    >Strand</label
                                ><select
                                    :id="`student-strand-${student.id}`"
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
                                    :for="`student-year-${student.id}`"
                                    class="school-label"
                                    >School year</label
                                ><select
                                    :id="`student-year-${student.id}`"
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
                                    :for="`student-grade-${student.id}`"
                                    class="school-label"
                                    >Grade level</label
                                ><select
                                    :id="`student-grade-${student.id}`"
                                    v-model="form.grade_level"
                                    class="school-input bg-white dark:bg-slate-950"
                                    required
                                >
                                    <option value="">Choose a grade</option>
                                    <option :value="11">Grade 11</option>
                                    <option :value="12">Grade 12</option>
                                </select>
                            </div>
                            <div>
                                <label
                                    :for="`student-section-${student.id}`"
                                    class="school-label"
                                    >Section</label
                                ><select
                                    :id="`student-section-${student.id}`"
                                    v-model="form.section"
                                    class="school-input bg-white dark:bg-slate-950"
                                    required
                                >
                                    <option value="">Choose a section</option>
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
                            class="flex flex-wrap gap-2 border-t border-slate-200 pt-4 dark:border-slate-800"
                        >
                            <Button
                                type="submit"
                                class="min-w-0 flex-1 bg-[#185b94] text-white hover:bg-[#104675]"
                                :disabled="form.processing"
                                >{{
                                    form.processing
                                        ? 'Saving…'
                                        : form.action === 'correct'
                                          ? 'Save correction'
                                          : hasPlacement
                                            ? 'Save new assignment'
                                            : 'Assign student'
                                }}</Button
                            ><Button
                                v-if="form.action === 'correct'"
                                type="button"
                                variant="outline"
                                aria-label="Cancel correction"
                                :disabled="form.processing"
                                @click="prepare('move')"
                                >Cancel</Button
                            >
                        </div>
                    </form>
                </section>
                <TabsRoot
                    v-model="activeTab"
                    class="flex flex-col border-t lg:min-h-0 lg:border-t-0 lg:border-l dark:border-slate-800"
                >
                    <div class="border-b px-5 py-4 dark:border-slate-800">
                        <TabsList
                            class="inline-flex gap-1 rounded-lg bg-slate-100 p-1 dark:bg-slate-900"
                            aria-label="Student assignment records"
                            ><TabsTrigger
                                value="current"
                                class="flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-slate-500 outline-none focus-visible:ring-2 focus-visible:ring-blue-500 data-[state=active]:bg-white data-[state=active]:text-[#185b94] data-[state=active]:shadow-xs dark:text-slate-400 dark:data-[state=active]:bg-slate-800 dark:data-[state=active]:text-blue-300"
                                >Current</TabsTrigger
                            ><TabsTrigger
                                value="history"
                                class="flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium text-slate-500 outline-none focus-visible:ring-2 focus-visible:ring-blue-500 data-[state=active]:bg-white data-[state=active]:text-[#185b94] data-[state=active]:shadow-xs dark:text-slate-400 dark:data-[state=active]:bg-slate-800 dark:data-[state=active]:text-blue-300"
                                >History<span
                                    class="rounded-md bg-slate-200/70 px-1.5 py-0.5 text-[11px] tabular-nums dark:bg-slate-700"
                                    >{{ history.length }}</span
                                ></TabsTrigger
                            ></TabsList
                        >
                    </div>
                    <TabsContent
                        value="current"
                        class="flex-1 p-5 outline-none lg:min-h-0 lg:overflow-y-auto"
                    >
                        <article
                            v-if="hasPlacement"
                            class="rounded-lg border border-slate-200 p-4 dark:border-slate-800"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-semibold">
                                        {{
                                            currentStrand?.code ??
                                            'Strand not set'
                                        }}
                                    </h3>
                                    <p
                                        class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                                    >
                                        {{
                                            student.grade_level
                                                ? `Grade ${student.grade_level}`
                                                : 'Grade not set'
                                        }}
                                        ·
                                        {{
                                            student.section
                                                ? `Section ${student.section}`
                                                : 'Section not set'
                                        }}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 rounded-full bg-emerald-50 px-2 py-1 text-xs text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300"
                                    >Current</span
                                >
                            </div>
                            <p
                                class="mt-4 text-xs text-slate-500 dark:text-slate-400"
                            >
                                {{
                                    student.school_year ?? 'School year not set'
                                }}
                            </p>
                            <p
                                v-if="student.enrollment_started_at"
                                class="mt-2 text-xs text-slate-500 dark:text-slate-400"
                            >
                                Assigned
                                {{ date(student.enrollment_started_at) }}
                            </p>
                            <div
                                class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-3 dark:border-slate-800"
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    :disabled="form.processing"
                                    @click="prepare('move')"
                                    >Move assignment</Button
                                ><Button
                                    size="sm"
                                    variant="ghost"
                                    :disabled="form.processing"
                                    @click="prepare('correct')"
                                    >Correct assignment</Button
                                >
                            </div>
                        </article>
                        <div
                            v-else
                            class="flex min-h-64 flex-col items-center justify-center gap-3 px-4 text-center"
                        >
                            <GraduationCap
                                class="size-8 text-slate-400"
                                aria-hidden="true"
                            />
                            <h3 class="text-sm font-semibold">
                                No current assignment
                            </h3>
                            <p
                                class="max-w-64 text-sm leading-6 text-slate-500 dark:text-slate-400"
                            >
                                Use the form to set this student’s first
                                placement.
                            </p>
                        </div>
                    </TabsContent>
                    <TabsContent
                        value="history"
                        class="flex-1 p-5 outline-none lg:min-h-0 lg:overflow-y-auto"
                    >
                        <div
                            v-if="!history.length"
                            class="flex min-h-64 flex-col items-center justify-center gap-3 px-4 text-center"
                        >
                            <History
                                class="size-8 text-slate-400"
                                aria-hidden="true"
                            />
                            <h3 class="text-sm font-semibold">
                                No assignment moves recorded yet
                            </h3>
                            <p
                                class="max-w-64 text-sm leading-6 text-slate-500 dark:text-slate-400"
                            >
                                The previous placement is saved here whenever
                                you move this student.
                            </p>
                        </div>
                        <ul v-else class="grid gap-3">
                            <li
                                v-for="assignment in history"
                                :key="assignment.id"
                                class="rounded-lg border border-slate-200 p-4 dark:border-slate-800"
                            >
                                <div
                                    class="flex items-start justify-between gap-3"
                                >
                                    <div>
                                        <h3 class="font-semibold">
                                            {{
                                                assignment.strand_code ??
                                                'Strand not set'
                                            }}
                                        </h3>
                                        <p
                                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                                        >
                                            {{
                                                assignment.grade_level
                                                    ? `Grade ${assignment.grade_level}`
                                                    : 'Grade not set'
                                            }}
                                            ·
                                            {{
                                                assignment.section
                                                    ? `Section ${assignment.section}`
                                                    : 'Section not set'
                                            }}
                                        </p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                                        >Ended</span
                                    >
                                </div>
                                <p
                                    class="mt-4 text-xs text-slate-500 dark:text-slate-400"
                                >
                                    {{
                                        assignment.school_year ??
                                        'School year not set'
                                    }}
                                </p>
                                <p
                                    class="mt-2 text-xs leading-5 text-slate-500 dark:text-slate-400"
                                >
                                    <template v-if="assignment.started_at"
                                        >Assigned
                                        {{ date(assignment.started_at) }}
                                        · </template
                                    >Ended {{ date(assignment.ended_at) }}
                                </p>
                            </li>
                        </ul>
                    </TabsContent>
                </TabsRoot>
            </div>
            <div
                class="flex shrink-0 items-center justify-between gap-3 border-t px-5 py-3 dark:border-slate-800"
            >
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Previously submitted evaluations keep their original
                    details.
                </p>
                <DialogClose as-child
                    ><Button variant="outline">Done</Button></DialogClose
                >
            </div>
        </DialogContent>
    </Dialog>
</template>
