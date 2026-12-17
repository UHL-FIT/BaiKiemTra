<?php
function icon(string $name, int $size = 20): string {
    static $paths = [
        'pin' => 'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
        'area' => 'M8 3H4a1 1 0 0 0-1 1v4M16 3h4a1 1 0 0 1 1 1v4M3 16v4a1 1 0 0 0 1 1h4M16 21h4a1 1 0 0 0 1-1v-4M8 16l8-8m-4 0h4v4M8 12v4h4',
        'users' => 'M16 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M17 3.4a4 4 0 0 1 0 7.2M18 14.4a5 5 0 0 1 4 4.9V21',
        'search' => 'M18.5 10.5a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-2.3 5.7 5.3 5.3',
        'arrow' => 'M3 12h17m-7-7 7 7-7 7',
        'camera' => 'M3 6h4l2-3h6l2 3h4a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1ZM16 13a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'plus' => 'M5 12h14M12 5v14',
        'minus' => 'M5 12h14',
        'close' => 'M5 5l14 14M5 19 19 5',
        'copy' => 'M10 8h9a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-9a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2ZM15 4V3H5a2 2 0 0 0-2 2v10h1',
        'check' => 'M4 12l5 5L20 6',
        'home' => 'M2 11 12 3l10 8M5 10v10h5v-6h4v6h5V10',
    ];
    return '<svg aria-hidden="true" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="'.$paths[$name].'"/></svg>';
}

function brand(): string {
    return '<a class="logo" href="'.BASE_URL.'pages/home.php" aria-label="PhòngTrọ · Trang chủ">
        <svg width="39" height="39" aria-hidden="true" viewBox="0 0 40 40" fill="none">
          <path d="M3 17q0-2 2-3.5L17 4q3-2.5 6 0l12 9.5q2 1.5 2 4V32a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5Z" fill="currentColor"/>
          <path d="M12 23a4.6 4.6 0 0 1 8-3.5 4.6 4.6 0 0 1 8 3.5q0 3.2-8 8-8-4.8-8-8Z" fill="white"/>
        </svg><span>Phòng<b>Trọ</b></span></a>';
}
