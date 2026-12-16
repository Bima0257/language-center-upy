<script setup>
import { computed } from 'vue';

const props = defineProps({
    certificateNo: { type: String, required: true },
    issueDate: { type: String, required: true },
    testTakerName: { type: String, required: true },
    studentId: { type: String, required: true },
    listeningScore: { type: Number, required: true },
    readingScore: { type: Number, required: true },
    totalScore: { type: Number, default: null },
    cefrLevel: { type: String, required: true },
    cefrTitle: { type: String, required: true },
    cefrDescription: { type: String, required: true },
    testDate: { type: String, required: true },
    studyProgram: { type: String, default: '' },
    faculty: { type: String, default: '' },
    testMode: { type: String, default: 'Online' },
    administrationDate: { type: String, default: '-' },
    headName: { type: String, required: true },
    headNidn: { type: String, default: '-' },
    institutionName: { type: String, default: 'Language Center Universitas PGRI Yogyakarta' },
    institutionAddress: { type: String, default: 'Jl. PGRI I No. 117, Sonosewu, Bantul, D.I. Yogyakarta 55182' },
    qrDataUri: { type: String, default: null },
    judulUjian: { type: String, default: 'English Proficiency Test' },
    logoSrc: { type: String, default: '/assets/certificate/upy-seal.png' },
    // Dipertahankan agar payload lama tidak menjadi atribut DOM; tidak ditampilkan.
    validUntil: { type: String, default: null },
    verificationToken: { type: String, default: null },
});

const resolvedTotalScore = computed(() => props.totalScore ?? props.listeningScore + props.readingScore);

const studyProgramLabel = computed(() => {
    const program = String(props.studyProgram || '').trim();
    const faculty = String(props.faculty || '').trim();

    if (program !== '' && faculty !== '') {
        return `${program} (${faculty})`;
    }

    return program || faculty || '-';
});
</script>

<template>
    <article class="certificate-frame" aria-label="English Proficiency Test official score certificate">
        <div class="certificate">
            <div class="cert-body">
                <div class="cert-header-block">
                    <header class="cert-header">
                        <div class="cert-brand">
                            <img
                                class="cert-logo"
                                :src="logoSrc"
                                alt="Universitas PGRI Yogyakarta seal"
                            />
                            <div class="cert-brand-text">
                                <p class="cert-brand-name">UPY Language Center</p>
                                <p class="cert-brand-university">Universitas PGRI Yogyakarta</p>
                            </div>
                        </div>

                        <dl class="cert-meta">
                            <dt class="cert-label">Certificate No.</dt>
                            <dd class="cert-value" :title="certificateNo">{{ certificateNo }}</dd>
                        </dl>
                    </header>

                    <div class="cert-rule" aria-hidden="true"></div>
                </div>

                <section class="cert-identity" aria-label="Certificate identity">
                    <div class="cert-title-block">
                        <h1 class="cert-title">{{ judulUjian || 'English Proficiency Test' }}</h1>
                        <p class="cert-subtitle">Official Score Certificate</p>
                    </div>

                    <div class="cert-taker">
                        <p class="cert-eyebrow">TEST TAKER</p>
                        <h2 class="cert-taker-name" :title="testTakerName">{{ testTakerName }}</h2>
                        <p class="cert-student-id">Student ID: <strong>{{ studentId }}</strong></p>
                    </div>
                </section>

                <section class="cert-score-panel" aria-label="Test scores">
                    <dl class="cert-total">
                        <dt class="cert-total-label">TOTAL SCORE</dt>
                        <dd class="cert-total-value">{{ resolvedTotalScore }}</dd>
                    </dl>

                    <div class="cert-metrics">
                        <dl class="cert-metric">
                            <dt class="cert-metric-label">Listening</dt>
                            <dd class="cert-metric-value">{{ listeningScore }}</dd>
                        </dl>
                        <span class="cert-metric-rule" aria-hidden="true"></span>
                        <dl class="cert-metric">
                            <dt class="cert-metric-label">Reading</dt>
                            <dd class="cert-metric-value">{{ readingScore }}</dd>
                        </dl>
                    </div>

                    <div class="cert-cefr">
                        <dl class="cert-cefr-level">
                            <dt class="cert-cefr-label">CEFR Level</dt>
                            <dd class="cert-cefr-value">{{ cefrLevel }}</dd>
                        </dl>
                        <span class="cert-cefr-rule" aria-hidden="true"></span>
                        <div class="cert-cefr-detail">
                            <p class="cert-cefr-title">{{ cefrTitle }}</p>
                            <p class="cert-cefr-description">{{ cefrDescription }}</p>
                        </div>
                    </div>
                </section>

                <section class="cert-details" aria-label="Test details">
                    <dl class="cert-detail-item">
                        <dt class="cert-detail-label">Date of Test</dt>
                        <dd class="cert-detail-value">{{ testDate }}</dd>
                    </dl>
                    <span class="cert-detail-rule" aria-hidden="true"></span>
                    <dl class="cert-detail-item">
                        <dt class="cert-detail-label">Study Program &amp; Faculty</dt>
                        <dd class="cert-detail-value">{{ studyProgramLabel }}</dd>
                    </dl>
                    <span class="cert-detail-rule" aria-hidden="true"></span>
                    <dl class="cert-detail-item">
                        <dt class="cert-detail-label">Test Mode &amp; Administration Date</dt>
                        <dd class="cert-detail-value">{{ testMode }} · {{ administrationDate }}</dd>
                    </dl>
                </section>

                <p class="cert-statement">
                    This certificate confirms that the test taker named above completed the English Proficiency Test administered by the Language Center, Universitas PGRI Yogyakarta.
                </p>

                <section class="cert-verification-row" aria-label="Document verification">
                    <div class="cert-qr-block">
                        <img
                            v-if="qrDataUri"
                            class="cert-qr"
                            :src="qrDataUri"
                            alt="QR code untuk verifikasi sertifikat"
                        />
                        <div class="cert-qr-copy">
                            <p class="cert-qr-title">Official Document Verification</p>
                            <p class="cert-qr-text">Scan this QR code to authenticate score validity.</p>
                        </div>
                    </div>

                    <span class="cert-verification-rule" aria-hidden="true"></span>

                    <div class="cert-signatory">
                        <p class="cert-signatory-title">Head of Language Center<br />Universitas PGRI Yogyakarta</p>
                        <p class="cert-head-name">{{ headName }}</p>
                        <p class="cert-head-nidn">NIDN: {{ headNidn }}</p>
                    </div>
                </section>

                <footer class="cert-footer">
                    <div class="cert-institution">
                        <p>{{ institutionName }}</p>
                        <p>{{ institutionAddress }}</p>
                    </div>
                    <p class="cert-issue">Issue Date: {{ issueDate }}</p>
                </footer>
            </div>

            <span class="cert-bottom-accent" aria-hidden="true"></span>
        </div>
    </article>
</template>

<style scoped>
.certificate-frame {
    container-type: inline-size;
    width: 100%;
    font-family: 'Urbanist', system-ui, -apple-system, 'Segoe UI', sans-serif;
}

.certificate {
    --cert-navy: #0b2a6b;
    --cert-ink: #0f172a;
    --cert-muted: #4b5b78;
    --cert-line: #c9d2e3;
    --cert-panel: #eef2f9;
    --cert-panel-soft: #e2e9f5;
    --cert-accent: #3f6fc0;
    --cert-white: #ffffff;
    --cert-offwhite: #fdfdfb;
    --cert-u: calc(100vw / 1536);
    --cert-hairline: max(1px, calc(var(--cert-u) * 1));

    position: relative;
    display: flex;
    flex-direction: column;
    width: 100%;
    aspect-ratio: 3 / 2;
    overflow: hidden;
    border: calc(var(--cert-u) * 5) solid var(--cert-navy);
    background-color: var(--cert-offwhite);
    color: var(--cert-ink);
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

@supports (container-type: inline-size) {
    .certificate {
        --cert-u: calc(100cqw / 1536);
    }
}

.cert-body {
    display: flex;
    flex: 1;
    flex-direction: column;
    justify-content: space-between;
    min-height: 0;
    padding: calc(var(--cert-u) * 30) calc(var(--cert-u) * 64) calc(var(--cert-u) * 20);
}

.cert-header-block {
    flex: none;
}

.cert-header {
    display: flex;
    flex: none;
    align-items: center;
    justify-content: space-between;
    gap: calc(var(--cert-u) * 32);
}

.cert-brand {
    display: flex;
    align-items: center;
    gap: calc(var(--cert-u) * 20);
    min-width: 0;
}

.cert-logo {
    flex: none;
    width: calc(var(--cert-u) * 80);
    height: calc(var(--cert-u) * 80);
    object-fit: contain;
}

.cert-brand-text {
    display: flex;
    flex-direction: column;
    gap: calc(var(--cert-u) * 3);
    min-width: 0;
}

.cert-brand-name {
    margin: 0;
    overflow: hidden;
    font-size: calc(var(--cert-u) * 27);
    line-height: 1.1;
    font-weight: 800;
    letter-spacing: 0.015em;
    color: var(--cert-navy);
    text-overflow: ellipsis;
    text-transform: uppercase;
    white-space: nowrap;
}

.cert-brand-university {
    margin: 0;
    overflow: hidden;
    font-size: calc(var(--cert-u) * 19);
    line-height: 1.2;
    color: var(--cert-ink);
    text-overflow: ellipsis;
    white-space: nowrap;
}

.cert-meta {
    display: flex;
    flex: none;
    flex-direction: column;
    align-items: flex-end;
    gap: calc(var(--cert-u) * 3);
    max-width: calc(var(--cert-u) * 420);
    margin: 0;
    text-align: right;
}

.cert-label {
    margin: 0;
    font-size: calc(var(--cert-u) * 17);
    line-height: 1.2;
    color: var(--cert-muted);
}

.cert-value {
    max-width: 100%;
    margin: 0;
    overflow: hidden;
    font-size: calc(var(--cert-u) * 21);
    line-height: 1.2;
    font-weight: 700;
    color: var(--cert-ink);
    text-overflow: ellipsis;
    white-space: nowrap;
}

.cert-rule {
    flex: none;
    height: var(--cert-hairline);
    margin-top: calc(var(--cert-u) * 18);
    background-color: var(--cert-line);
}

.cert-identity {
    display: grid;
    flex: none;
    grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
    gap: calc(var(--cert-u) * 44);
    padding-top: calc(var(--cert-u) * 30);
}

.cert-title-block {
    min-width: 0;
}

.cert-title {
    display: -webkit-box;
    margin: 0;
    overflow: hidden;
    font-size: calc(var(--cert-u) * 52);
    line-height: 1.05;
    font-weight: 800;
    letter-spacing: -0.02em;
    color: var(--cert-ink);
    overflow-wrap: anywhere;
    text-overflow: ellipsis;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.cert-subtitle {
    margin: calc(var(--cert-u) * 7) 0 0;
    font-size: calc(var(--cert-u) * 25);
    line-height: 1.2;
    letter-spacing: 0.02em;
    color: var(--cert-muted);
}

.cert-taker {
    min-width: 0;
    padding-left: calc(var(--cert-u) * 36);
    border-left: var(--cert-hairline) solid var(--cert-line);
}

.cert-eyebrow {
    margin: 0;
    font-size: calc(var(--cert-u) * 18);
    line-height: 1.2;
    font-weight: 600;
    letter-spacing: 0.08em;
    color: var(--cert-muted);
}

.cert-taker-name {
    display: -webkit-box;
    margin: calc(var(--cert-u) * 5) 0 0;
    overflow: hidden;
    font-size: calc(var(--cert-u) * 34);
    line-height: 1.15;
    font-weight: 800;
    letter-spacing: 0.005em;
    color: var(--cert-ink);
    overflow-wrap: anywhere;
    text-overflow: ellipsis;
    text-transform: uppercase;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.cert-student-id {
    margin: calc(var(--cert-u) * 5) 0 0;
    font-size: calc(var(--cert-u) * 20);
    line-height: 1.3;
    color: var(--cert-ink);
}

.cert-student-id strong {
    font-weight: 700;
}

.cert-score-panel {
    display: flex;
    flex: none;
    align-items: stretch;
    min-height: calc(var(--cert-u) * 208);
    margin-top: calc(var(--cert-u) * 30);
    overflow: hidden;
    border: var(--cert-hairline) solid var(--cert-line);
    border-radius: calc(var(--cert-u) * 18);
    background-color: var(--cert-panel);
}

.cert-total {
    display: flex;
    flex: none;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: calc(var(--cert-u) * 4);
    width: calc(var(--cert-u) * 296);
    margin: 0;
    padding: 0 calc(var(--cert-u) * 18);
    background-color: var(--cert-navy);
    color: var(--cert-white);
    text-align: center;
}

.cert-total-label {
    margin: 0;
    font-size: calc(var(--cert-u) * 25);
    line-height: 1.1;
    font-weight: 700;
    letter-spacing: 0.06em;
}

.cert-total-value {
    margin: 0;
    font-size: calc(var(--cert-u) * 72);
    line-height: 1;
    font-weight: 800;
    letter-spacing: -0.01em;
}

.cert-metrics {
    display: flex;
    flex: 1;
    align-items: center;
    justify-content: space-evenly;
    gap: calc(var(--cert-u) * 14);
    min-width: 0;
    padding: 0 calc(var(--cert-u) * 22);
}

.cert-metric {
    display: flex;
    flex: 1;
    flex-direction: column;
    align-items: center;
    gap: calc(var(--cert-u) * 4);
    min-width: 0;
    margin: 0;
}

.cert-metric-label {
    margin: 0;
    font-size: calc(var(--cert-u) * 20);
    line-height: 1.2;
    color: var(--cert-ink);
}

.cert-metric-value {
    margin: 0;
    font-size: calc(var(--cert-u) * 46);
    line-height: 1;
    font-weight: 800;
    color: var(--cert-ink);
}

.cert-metric-rule {
    flex: none;
    width: var(--cert-hairline);
    height: calc(var(--cert-u) * 96);
    background-color: var(--cert-line);
}

.cert-cefr {
    display: flex;
    flex: none;
    align-items: center;
    gap: calc(var(--cert-u) * 18);
    width: calc(var(--cert-u) * 458);
    margin: calc(var(--cert-u) * 24) 0;
    padding: calc(var(--cert-u) * 8) calc(var(--cert-u) * 24);
    border-radius: calc(var(--cert-u) * 16);
    background-color: var(--cert-panel-soft);
}

.cert-cefr-level {
    display: flex;
    flex: none;
    flex-direction: column;
    gap: calc(var(--cert-u) * 2);
    width: calc(var(--cert-u) * 126);
    margin: 0;
}

.cert-cefr-label {
    margin: 0;
    font-size: calc(var(--cert-u) * 19);
    line-height: 1.2;
    color: var(--cert-ink);
}

.cert-cefr-value {
    margin: 0;
    font-size: calc(var(--cert-u) * 54);
    line-height: 1;
    font-weight: 800;
    color: var(--cert-ink);
}

.cert-cefr-rule {
    flex: none;
    align-self: stretch;
    width: var(--cert-hairline);
    background-color: var(--cert-line);
}

.cert-cefr-detail {
    min-width: 0;
}

.cert-cefr-title {
    margin: 0;
    font-size: calc(var(--cert-u) * 24);
    line-height: 1.2;
    font-weight: 700;
    color: var(--cert-ink);
}

.cert-cefr-description {
    margin: calc(var(--cert-u) * 5) 0 0;
    font-size: calc(var(--cert-u) * 18);
    line-height: 1.3;
    color: var(--cert-muted);
}

.cert-details {
    display: flex;
    flex: none;
    align-items: stretch;
    margin-top: calc(var(--cert-u) * 28);
    padding: calc(var(--cert-u) * 14) 0;
    border-top: var(--cert-hairline) solid var(--cert-line);
    border-bottom: var(--cert-hairline) solid var(--cert-line);
}

.cert-detail-item {
    flex: 1;
    min-width: 0;
    margin: 0;
    padding: 0 calc(var(--cert-u) * 22);
}

.cert-detail-item:first-child {
    padding-left: 0;
}

.cert-detail-item:last-child {
    padding-right: 0;
}

.cert-detail-label {
    margin: 0;
    font-size: calc(var(--cert-u) * 16);
    line-height: 1.2;
    font-weight: 600;
    letter-spacing: 0.06em;
    color: var(--cert-muted);
    text-transform: uppercase;
}

.cert-detail-value {
    margin: calc(var(--cert-u) * 4) 0 0;
    overflow-wrap: anywhere;
    font-size: calc(var(--cert-u) * 22);
    line-height: 1.3;
    font-weight: 600;
    color: var(--cert-ink);
}

.cert-detail-rule {
    flex: none;
    width: var(--cert-hairline);
    background-color: var(--cert-line);
}

.cert-statement {
    flex: none;
    max-width: calc(var(--cert-u) * 1120);
    margin: calc(var(--cert-u) * 20) 0 0;
    font-size: calc(var(--cert-u) * 18);
    line-height: 1.45;
    font-style: italic;
    color: var(--cert-muted);
}

.cert-verification-row {
    display: flex;
    flex: none;
    align-items: center;
    gap: calc(var(--cert-u) * 28);
    margin-top: calc(var(--cert-u) * 20);
}

.cert-qr-block {
    display: flex;
    flex: 1;
    align-items: center;
    gap: calc(var(--cert-u) * 20);
    min-width: 0;
}

.cert-qr {
    flex: none;
    width: calc(var(--cert-u) * 132);
    height: calc(var(--cert-u) * 132);
    object-fit: contain;
}

.cert-qr-copy {
    min-width: 0;
}

.cert-qr-title {
    margin: 0;
    font-size: calc(var(--cert-u) * 20);
    line-height: 1.2;
    font-weight: 700;
    color: var(--cert-ink);
}

.cert-qr-text {
    max-width: calc(var(--cert-u) * 420);
    margin: calc(var(--cert-u) * 4) 0 0;
    font-size: calc(var(--cert-u) * 16);
    line-height: 1.35;
    color: var(--cert-muted);
}

.cert-verification-rule {
    flex: none;
    align-self: stretch;
    width: var(--cert-hairline);
    background-color: var(--cert-line);
}

.cert-signatory {
    flex: none;
    width: calc(var(--cert-u) * 430);
    padding-left: calc(var(--cert-u) * 28);
}

.cert-signatory-title {
    margin: 0;
    font-size: calc(var(--cert-u) * 18);
    line-height: 1.3;
    color: var(--cert-muted);
}

.cert-head-name {
    margin: calc(var(--cert-u) * 6) 0 0;
    font-size: calc(var(--cert-u) * 24);
    line-height: 1.2;
    font-weight: 700;
    color: var(--cert-ink);
}

.cert-head-nidn {
    margin: calc(var(--cert-u) * 3) 0 0;
    font-size: calc(var(--cert-u) * 18);
    line-height: 1.2;
    color: var(--cert-muted);
}

.cert-footer {
    display: flex;
    flex: none;
    align-items: flex-end;
    justify-content: space-between;
    gap: calc(var(--cert-u) * 24);
    padding-top: calc(var(--cert-u) * 12);
    border-top: var(--cert-hairline) solid var(--cert-line);
}

.cert-institution {
    min-width: 0;
}

.cert-institution p {
    margin: 0;
    font-size: calc(var(--cert-u) * 16);
    line-height: 1.35;
    color: var(--cert-muted);
}

.cert-issue {
    flex: none;
    margin: 0;
    font-size: calc(var(--cert-u) * 16);
    line-height: 1.35;
    font-weight: 600;
    color: var(--cert-muted);
    text-align: right;
}

.cert-bottom-accent {
    position: absolute;
    right: calc(var(--cert-u) * 64);
    bottom: 0;
    width: calc(var(--cert-u) * 180);
    height: calc(var(--cert-u) * 7);
    background-color: var(--cert-accent);
}

@media print {
    .certificate {
        page: certificate;
        break-inside: avoid;
    }
}

@page certificate {
    size: A4 landscape;
    margin: 0;
}
</style>
