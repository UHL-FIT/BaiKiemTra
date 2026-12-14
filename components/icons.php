<?php
function icon(string $name, int $size = 20): string {
    static $paths = [
        'heart' => 'M20.8 4.9a5.5 5.5 0 0 0-7.8 0l-1 1-1-1a5.5 5.5 0 0 0-7.8 7.8L12 21.5l8.8-8.8a5.5 5.5 0 0 0 0-7.8Z',
        'pin' => 'M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0ZM15 10a3 3 0 1 1-6 0 3 3 0 0 1 6 0',
        'wallet' => 'M20 8V6a1 1 0 0 0-1-1H5a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h14a1 1 0 0 0 1-1v-3M3 7a2 2 0 0 0 2 2h15a1 1 0 0 1 1 1v2h-4a2 2 0 0 0 0 4h4v-4',
        'area' => 'M8 3H4a1 1 0 0 0-1 1v4M16 3h4a1 1 0 0 1 1 1v4M3 16v4a1 1 0 0 0 1 1h4M16 21h4a1 1 0 0 0 1-1v-4M8 16l8-8m-4 0h4v4M8 12v4h4',
        'users' => 'M16 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0M17 3.4a4 4 0 0 1 0 7.2M18 14.4a5 5 0 0 1 4 4.9V21',
        'chevron' => 'M6 9l6 6 6-6',
        'search' => 'M18.5 10.5a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-2.3 5.7 5.3 5.3',
        'sort' => 'M7 20V4L3 8m4-4 4 4m6-4v16l4-4m-4 4-4-4',
        'arrow' => 'M3 12h17m-7-7 7 7-7 7',
        'grid' => 'M3 3h7v7H3ZM14 3h7v7h-7ZM3 14h7v7H3ZM14 14h7v7h-7Z',
        'list' => 'M4 5h1m4 0h12M4 12h1m4 0h12M4 19h1m4 0h12',
        'message' => 'M21 14a5 5 0 0 1-5 5H9l-6 3V8a5 5 0 0 1 5-5h8a5 5 0 0 1 5 5ZM8 9h8m-8 4h5',
        'camera' => 'M3 6h4l2-3h6l2 3h4a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1ZM16 13a4 4 0 1 1-8 0 4 4 0 0 1 8 0',
        'plus' => 'M5 12h14M12 5v14',
        'minus' => 'M5 12h14',
        'close' => 'M5 5l14 14M5 19 19 5',
        'copy' => 'M10 8h9a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-9a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2ZM15 4V3H5a2 2 0 0 0-2 2v10h1',
        'check' => 'M4 12l5 5L20 6',
        'shield' => 'M12 22S3 19 3 11V5l9-3 9 3v6c0 8-9 11-9 11ZM8 12l3 3 5-6',
        'menu' => 'M3 6h18M3 12h18M3 18h18',
        'home' => 'M2 11 12 3l10 8M5 10v10h5v-6h4v6h5V10',
        'user' => 'M4 21a8 8 0 0 1 16 0M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0',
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
