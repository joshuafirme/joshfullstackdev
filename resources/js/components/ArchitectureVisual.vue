<script setup>
import { ref, useId } from "vue";
const id = useId().replace(/:/g, "");
const tilt = ref({ x: 0, y: 0 });
function move(event) {
    const r = event.currentTarget.getBoundingClientRect();
    tilt.value = {
        x: (event.clientX - r.left - r.width / 2) / 42,
        y: (event.clientY - r.top - r.height / 2) / 42,
    };
}
</script>
<template>
    <div
        class="architecture-visual"
        @pointermove="move"
        @pointerleave="tilt = { x: 0, y: 0 }"
    >
        <div class="visual-topline">
            <span class="mono">SYSTEMS, CONNECTED.</span
            ><span class="visual-live"><span /> Conceptual architecture</span>
        </div>
        <svg
            class="architecture-svg"
            viewBox="0 0 660 580"
            role="img"
            aria-label="Conceptual software network: applications connect to an API, payment gateway, database, cloud and asynchronous jobs."
            :style="{
                transform: 'translate(' + tilt.x + 'px,' + tilt.y + 'px)',
            }"
        >
            <defs>
                <pattern
                    :id="id + 'grid'"
                    width="36"
                    height="36"
                    patternUnits="userSpaceOnUse"
                >
                    <path
                        d="M36 0H0V36"
                        fill="none"
                        stroke="#242B35"
                        stroke-width=".5"
                    />
                </pattern>
                <radialGradient :id="id + 'glow'">
                    <stop stop-color="#2DD4BF" stop-opacity=".1" />
                    <stop offset="1" stop-color="#2DD4BF" stop-opacity="0" />
                </radialGradient>
            </defs>
            <rect width="660" height="580" :fill="'url(#' + id + 'grid)'" />
            <ellipse
                cx="342"
                cy="294"
                rx="255"
                ry="235"
                :fill="'url(#' + id + 'glow)'"
            />
            <g fill="none" stroke="#37434c" stroke-width="1.3">
                <path d="M142 153H238V277H282" />
                <path d="M150 397H230V315H282" />
                <path d="M382 292H462V140H520" />
                <path d="M382 292H500V292H538" />
                <path d="M332 342V441H459" />
                <path d="M330 242V94H345" />
                <path
                    d="M142 178V374M520 165V263M482 317V418"
                    stroke-dasharray="3 8"
                    opacity=".55"
                />
            </g>
            <g class="data-particles" fill="#2DD4BF">
                <circle r="3">
                    <animateMotion
                        dur="5s"
                        repeatCount="indefinite"
                        path="M142 153H238V277H282"
                    />
                </circle>
                <circle r="3">
                    <animateMotion
                        dur="6s"
                        repeatCount="indefinite"
                        path="M382 292H462V140H520"
                    />
                </circle>
                <circle r="3">
                    <animateMotion
                        dur="4s"
                        repeatCount="indefinite"
                        path="M382 292H500V292H538"
                    />
                </circle>
                <circle r="3">
                    <animateMotion
                        dur="7s"
                        repeatCount="indefinite"
                        path="M332 342V441H459"
                    />
                </circle>
                <circle r="2">
                    <animateMotion
                        dur="5.5s"
                        repeatCount="indefinite"
                        path="M150 397H230V315H282"
                    />
                </circle>
            </g>
            <g
                font-family="'JetBrains Mono',monospace"
                font-size="12"
                fill="#94A3B8"
            >
                <g transform="translate(74 115)">
                    <rect
                        width="126"
                        height="76"
                        rx="3"
                        fill="#11161c"
                        stroke="#34414a"
                    />
                    <path
                        d="M16 22h35v24H16zM16 28h35M21 25h1m3 0h1"
                        stroke="#94A3B8"
                        fill="none"
                    />
                    <text x="16" y="64">APPLICATIONS</text>
                </g>
                <g transform="translate(76 360)">
                    <rect
                        width="126"
                        height="76"
                        rx="3"
                        fill="#11161c"
                        stroke="#34414a"
                    />
                    <rect
                        x="18"
                        y="14"
                        width="18"
                        height="29"
                        rx="3"
                        fill="none"
                        stroke="#94A3B8"
                    />
                    <path d="M24 38h6" stroke="#94A3B8" />
                    <text x="16" y="64">MOBILE CLIENT</text>
                </g>
                <g transform="translate(283 243)">
                    <rect
                        width="100"
                        height="100"
                        rx="4"
                        fill="#122723"
                        stroke="#2DD4BF"
                    />
                    <path
                        d="m35 28-9 9 9 9m30-18 9 9-9 9M53 24l-7 26"
                        stroke="#2DD4BF"
                        stroke-width="2"
                        fill="none"
                    />
                    <text x="50" y="75" text-anchor="middle" fill="#b9eee4">
                        API LAYER
                    </text>
                </g>
                <g transform="translate(478 102)">
                    <rect
                        width="142"
                        height="76"
                        rx="3"
                        fill="#11161c"
                        stroke="#34414a"
                    />
                    <rect
                        x="16"
                        y="17"
                        width="32"
                        height="22"
                        rx="3"
                        fill="none"
                        stroke="#2DD4BF"
                    />
                    <path d="M16 25h32M22 33h8" stroke="#2DD4BF" />
                    <text x="16" y="62">PAYMENT GATEWAY</text>
                </g>
                <g transform="translate(514 258)">
                    <rect
                        width="126"
                        height="76"
                        rx="3"
                        fill="#11161c"
                        stroke="#34414a"
                    />
                    <ellipse
                        cx="31"
                        cy="19"
                        rx="15"
                        ry="6"
                        fill="none"
                        stroke="#94A3B8"
                    />
                    <path
                        d="M16 19v20c0 9 30 9 30 0V19M16 29c0 9 30 9 30 0"
                        fill="none"
                        stroke="#94A3B8"
                    />
                    <text x="16" y="64">DATA STORE</text>
                </g>
                <g transform="translate(425 406)">
                    <rect
                        width="142"
                        height="76"
                        rx="3"
                        fill="#11161c"
                        stroke="#34414a"
                    />
                    <path
                        d="M20 22h30m-5-5 5 5-5 5M50 36H20m5-5-5 5 5 5"
                        fill="none"
                        stroke="#94A3B8"
                    />
                    <text x="16" y="64">QUEUES & JOBS</text>
                </g>
                <g transform="translate(288 41)">
                    <rect
                        width="128"
                        height="76"
                        rx="3"
                        fill="#11161c"
                        stroke="#34414a"
                    />
                    <path
                        d="M19 37c-14-3-9-21 3-20 5-18 29-14 31 2 17-2 18 18 4 18Z"
                        transform="translate(1 1) scale(.7)"
                        fill="none"
                        stroke="#94A3B8"
                        stroke-width="1.6"
                    />
                    <text x="16" y="62">CLOUD INFRA</text>
                </g>
            </g>
            <g stroke="#34414a">
                <path
                    d="M16 16h12m-12 0v12M644 16h-12m12 0v12M16 564h12m-12 0v-12M644 564h-12m12 0v-12"
                />
            </g>
            <text
                x="34"
                y="533"
                font-family="monospace"
                font-size="11"
                letter-spacing="1.5"
                fill="#667985"
            >
                REQUEST · PROCESS · PERSIST
            </text>
        </svg>
        <div class="visual-bottomline mono">
            <span>RELIABILITY BY DESIGN</span><span>ASYNC / EVENT-DRIVEN</span>
        </div>
    </div>
</template>
