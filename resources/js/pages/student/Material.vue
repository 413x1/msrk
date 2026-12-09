<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CircleCheck } from '@lucide/vue';
import DiscussionThread from '@/components/msrk/DiscussionThread.vue';
import Page from '@/components/msrk/Page.vue';
import PdfViewer from '@/components/msrk/PdfViewer.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    material: {
        id: number;
        title: string;
        body: string | null;
        youtube_id: string | null;
        allow_download: boolean;
        status: string;
        subject: { id: number; title: string };
        course: { id: number; title: string };
        images: { id: number; url: string | null }[];
        pdfs: { id: number; name: string; url: string | null }[];
    };
    done: boolean;
    prevId: number | null;
    nextId: number | null;
    watermark: string;
    discussions: any[];
    subjectDiscussions: any[];
    canModerate: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kursus', href: '/kursus' }] },
});

const complete = () =>
    router.post(
        `/materi/${props.material.id}/selesai`,
        {},
        { preserveScroll: true },
    );
</script>

<template>
    <Head :title="material.title" />
    <Page>
        <Link
            :href="`/kursus/${material.course.id}`"
            class="text-sm text-muted-foreground hover:underline"
            >‹ {{ material.course.title }} · {{ material.subject.title }}</Link
        >
        <h1 class="mt-2 text-xl font-semibold sm:text-2xl">
            {{ material.title }}
        </h1>
        <p
            v-if="material.status !== 'terbit'"
            class="mt-2 text-sm text-amber-700"
        >
            Pratinjau: materi ini belum terbit.
        </p>

        <div
            v-if="material.youtube_id"
            class="mt-5 aspect-video overflow-hidden rounded-xl border bg-black"
        >
            <iframe
                class="size-full"
                :src="`https://www.youtube-nocookie.com/embed/${material.youtube_id}?rel=0`"
                :title="material.title"
                allow="
                    accelerometer;
                    encrypted-media;
                    gyroscope;
                    picture-in-picture;
                "
                allowfullscreen
            />
        </div>

        <div
            v-if="material.body"
            class="mt-5 max-w-3xl leading-relaxed whitespace-pre-line"
        >
            {{ material.body }}
        </div>

        <div
            v-if="material.images.length"
            class="mt-5 grid gap-3 sm:grid-cols-2"
        >
            <img
                v-for="img in material.images"
                :key="img.id"
                :src="img.url ?? ''"
                :alt="material.title"
                class="rounded-lg border bg-card"
                loading="lazy"
            />
        </div>

        <div v-for="pdf in material.pdfs" :key="pdf.id" class="mt-6">
            <div class="mb-2 flex items-center justify-between gap-2">
                <div class="text-sm font-medium">{{ pdf.name }}</div>
                <a
                    v-if="material.allow_download"
                    :href="`/materi/${material.id}/file/${pdf.id}`"
                    class="text-sm underline"
                    >Unduh</a
                >
            </div>
            <PdfViewer v-if="pdf.url" :url="pdf.url" :watermark="watermark" />
        </div>

        <div class="mt-8 flex flex-wrap items-center gap-2 border-t pt-5">
            <Button v-if="prevId" as-child variant="outline"
                ><Link :href="`/materi/${prevId}`">‹ Sebelumnya</Link></Button
            >
            <Button v-if="!done" class="h-11" @click="complete"
                >Tandai selesai</Button
            >
            <span
                v-else
                class="inline-flex items-center gap-1 text-sm text-green-700 dark:text-green-400"
                ><CircleCheck class="size-4" /> Selesai</span
            >
            <Button v-if="nextId" as-child variant="outline" class="ml-auto"
                ><Link :href="`/materi/${nextId}`">Berikutnya ›</Link></Button
            >
        </div>

        <div class="mt-8 grid gap-6">
            <DiscussionThread
                title="Diskusi materi"
                :threads="discussions"
                discussable-type="material"
                :discussable-id="material.id"
                :can-moderate="canModerate"
            />
            <DiscussionThread
                title="Diskusi subject"
                :threads="subjectDiscussions"
                discussable-type="subject"
                :discussable-id="material.subject.id"
                :can-moderate="canModerate"
            />
        </div>
    </Page>
</template>
