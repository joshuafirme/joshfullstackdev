<script setup>
import { useId } from "vue";
defineProps({ type: { type: String, default: "network" }, label: String });
const id = useId().replace(/:/g, "");
</script>
<template>
    <div class="project-artwork" :class="'art-' + type">
        <svg
            viewBox="0 0 900 540"
            role="img"
            :aria-label="
                label + ' — original conceptual technical illustration'
            "
        >
            <defs>
                <pattern
                    :id="id + 'p'"
                    width="45"
                    height="45"
                    patternUnits="userSpaceOnUse"
                >
                    <path
                        d="M45 0H0V45"
                        fill="none"
                        stroke="currentColor"
                        stroke-width=".5"
                    />
                </pattern>
            </defs>
            <rect width="900" height="540" fill="currentColor" opacity=".03" />
            <rect
                x="0"
                y="0"
                width="900"
                height="540"
                :fill="'url(#' + id + 'p)'"
                opacity=".3"
            />
            <g
                v-if="type === 'network' || type === 'middleware'"
                fill="none"
                stroke="currentColor"
            >
                <g transform="translate(450 260) rotate(-24) skewX(20)">
                    <path
                        v-for="n in 5"
                        :key="n"
                        :d="
                            'M-250 ' +
                            (-140 + n * 44) +
                            'H-105V' +
                            (-200 + n * 70) +
                            'H110V' +
                            (-140 + n * 44) +
                            'H270'
                        "
                        opacity=".35"
                    />
                    <rect
                        v-for="(xy, i) in [
                            [-290, -130],
                            [-290, 70],
                            [-70, -60],
                            [160, -140],
                            [180, 100],
                        ]"
                        :key="i"
                        :x="xy[0]"
                        :y="xy[1]"
                        width="120"
                        height="90"
                        rx="3"
                        fill="#132522"
                        stroke-width="1.6"
                    />
                    <rect
                        x="-67"
                        y="-78"
                        width="140"
                        height="105"
                        rx="3"
                        fill="#183d34"
                        stroke-width="2"
                    />
                    <path d="M-30-38h65M-30-24h45M-30-10h55" stroke-width="3" />
                    <circle cx="-229" cy="-85" r="16" />
                    <path
                        d="M203-112h35v22h-35zM213-90v9M193 137h60M193 150h40"
                    />
                </g>
                <text
                    x="55"
                    y="485"
                    font-family="monospace"
                    font-size="16"
                    letter-spacing="3"
                >
                    INTEGRATION / ORCHESTRATION
                </text>
            </g>
            <g v-else-if="type === 'transit'" fill="none" stroke="currentColor">
                <path
                    d="M-50 410 150 210 300 210 450 60M220 570 430 360 610 360 900 70M-40 120 280 440 570 440 780 230 950 230"
                    stroke-width="32"
                    opacity=".08"
                />
                <path
                    d="M-40 120 280 440H570L780 230H950M-50 410 150 210H300L450 60M220 570 430 360H610L900 70"
                    stroke-width="1"
                    opacity=".25"
                />
                <path
                    d="M120 335 245 210H405L550 355H685L825 215"
                    stroke-width="4"
                />
                <g
                    v-for="xy in [
                        [120, 335],
                        [245, 210],
                        [405, 210],
                        [550, 355],
                        [685, 355],
                        [825, 215],
                    ]"
                    :key="xy.join()"
                >
                    <circle
                        :cx="xy[0]"
                        :cy="xy[1]"
                        r="10"
                        fill="#122528"
                        stroke-width="3"
                    />
                    <circle :cx="xy[0]" :cy="xy[1]" r="3" fill="currentColor" />
                </g>
                <g transform="translate(414 237)">
                    <rect
                        width="100"
                        height="66"
                        rx="6"
                        fill="#183334"
                        stroke-width="1.5"
                    />
                    <path d="M17 20h66v24H17zM50 20v24M17 52h14m38 0h14" />
                    <circle cx="22" cy="66" r="5" />
                    <circle cx="78" cy="66" r="5" />
                </g>
                <text
                    x="55"
                    y="485"
                    font-family="monospace"
                    font-size="16"
                    letter-spacing="3"
                >
                    JOURNEYS, CONNECTED.
                </text>
            </g>
            <g v-else-if="type === 'map'" stroke="currentColor" fill="none">
                <path
                    v-for="n in 9"
                    :key="n"
                    :d="
                        'M' +
                        (-120 + n * 45) +
                        ' 540Q' +
                        (40 + n * 20) +
                        ' ' +
                        (170 - n * 18) +
                        ' ' +
                        (300 + n * 30) +
                        ' ' +
                        (300 - n * 12) +
                        'T' +
                        (920 + n * 10) +
                        ' ' +
                        (200 - n * 30)
                    "
                    opacity=".23"
                    stroke-width="1.5"
                />
                <path
                    d="M90 90 360 450 780 100M210 500 600 110 880 430"
                    stroke-width="30"
                    opacity=".045"
                />
                <path
                    d="m290 330 130-140 120 70 150-120"
                    stroke-width="2"
                    stroke-dasharray="5 8"
                />
                <g
                    v-for="(xy, i) in [
                        [290, 330],
                        [420, 190],
                        [540, 260],
                        [690, 140],
                    ]"
                    :key="i"
                    :transform="'translate(' + xy.join(' ') + ')'"
                >
                    <circle r="25" opacity=".2" fill="currentColor" />
                    <path
                        d="M0 6c-36-35 36-35 0 0Z"
                        fill="#193930"
                        stroke-width="2"
                    />
                    <circle cy="-14" r="5" />
                </g>
                <text
                    x="55"
                    y="485"
                    font-family="monospace"
                    font-size="16"
                    letter-spacing="3"
                >
                    LOCATION, IN CONTEXT.
                </text>
            </g>
            <g v-else-if="type === 'billing'" stroke="currentColor" fill="none">
                <circle
                    cx="450"
                    cy="260"
                    r="150"
                    stroke-dasharray="3 9"
                    opacity=".4"
                />
                <circle cx="450" cy="260" r="95" opacity=".2" />
                <path
                    d="M300 260a150 150 0 0 1 300 0M600 260a150 150 0 0 1-150 150"
                    stroke-width="2"
                />
                <g
                    v-for="xy in [
                        [300, 260],
                        [450, 110],
                        [600, 260],
                        [450, 410],
                    ]"
                    :key="xy.join()"
                    :transform="'translate(' + xy.join(' ') + ')'"
                >
                    <rect
                        x="-37"
                        y="-28"
                        width="74"
                        height="56"
                        rx="3"
                        fill="#152c26"
                    />
                    <path d="M-17-10h34M-17 0h25M-17 10h30" opacity=".8" />
                </g>
                <path
                    d="M430 245h40v28h-40zM430 253h40M438 265h9"
                    stroke-width="2"
                />
                <text
                    x="55"
                    y="485"
                    font-family="monospace"
                    font-size="16"
                    letter-spacing="3"
                >
                    CONTINUITY, ENGINEERED.
                </text>
            </g>
            <g v-else stroke="currentColor" fill="none">
                <g transform="translate(450 260) rotate(-20)">
                    <rect
                        x="-170"
                        y="-145"
                        width="340"
                        height="290"
                        rx="5"
                        fill="#172923"
                        stroke-width="1.5"
                    />
                    <path
                        d="M-130-95h260M-130-65h130M-130 10h110m-110 35h110m-110 35h150"
                        opacity=".5"
                    />
                    <rect x="60" y="-15" width="70" height="95" rx="3" />
                    <circle cx="95" cy="32" r="15" />
                    <path d="m-120-120 4 4 8-8" stroke-width="2" />
                </g>
                <text
                    x="55"
                    y="485"
                    font-family="monospace"
                    font-size="16"
                    letter-spacing="3"
                >
                    {{
                        type === "maintenance"
                            ? "MAINTENANCE / DISCOVERY"
                            : "DISCOVER / BOOK / PAY"
                    }}
                </text>
            </g>
        </svg>
        <span class="art-caption mono">Conceptual illustration</span>
    </div>
</template>
