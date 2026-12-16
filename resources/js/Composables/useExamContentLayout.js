const LONG_READING_CHAR_THRESHOLD = 700;
const LONG_READING_PARAGRAPH_THRESHOLD = 3;

export function plainTextFromHtml(value) {
    return String(value ?? "")
        .replace(/<script[\s\S]*?<\/script>/gi, " ")
        .replace(/<style[\s\S]*?<\/style>/gi, " ")
        .replace(/<[^>]*>/g, " ")
        .replace(/&nbsp;/gi, " ")
        .replace(/&amp;/gi, "&")
        .replace(/&lt;/gi, "<")
        .replace(/&gt;/gi, ">")
        .replace(/&quot;/gi, '"')
        .replace(/&#39;/gi, "'")
        .replace(/\s+/g, " ")
        .trim();
}

function countTextParagraphs(value) {
    const html = String(value ?? "");
    const blockCount = (html.match(/<(p|h[1-6]|li|blockquote|div)\b/gi) || []).length;

    if (blockCount > 0) return blockCount;

    return html.split(/\n+/).filter((line) => line.trim() !== "").length;
}

export function resolveExamContentLayout(materiSoal) {
    if (!materiSoal) return "question-only";

    const teks = plainTextFromHtml(materiSoal.isi_teks);
    const hasText = teks !== "";
    const hasAudio = String(materiSoal.url_audio ?? "").trim() !== "";
    const hasImage = String(materiSoal.url_gambar ?? "").trim() !== "";

    if (!hasText && !hasAudio && !hasImage) return "question-only";

    if (hasAudio && !hasImage && !hasText) return "audio-only";

    if (
        hasText
        && !hasAudio
        && !hasImage
        && (
            teks.length >= LONG_READING_CHAR_THRESHOLD
            || countTextParagraphs(materiSoal.isi_teks) >= LONG_READING_PARAGRAPH_THRESHOLD
        )
    ) {
        return "reading-split";
    }

    return "split";
}
