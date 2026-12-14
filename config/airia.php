<?php

return [
    'simulasi' => (bool) env('AIRIA_SIMULASI', false),
    'laju_min' => (float) env('AIRIA_LAJU_MIN', 0.5),
    'laju_maks' => (float) env('AIRIA_LAJU_MAKS', 3),
];