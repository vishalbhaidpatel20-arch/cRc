<?php

return [
    /*
     | Rows the server sends per list page. The data grid (resources/js/grid.jsx) pages through them on screen, so this is
     | large on purpose: a list only falls back to the server's Previous/Next bar when it has more rows than this.
     | Tests set it to 20 (tests/TestCase.php) so paging behaviour stays easy to exercise.
     */
    'per_page' => (int) env('CRC_PER_PAGE', 200),

    /*
     | The company the admins and agents work for (not a client company of the support desk). Shown on My profile, the
     | Users pages and the footer. Change it with CRC_COMPANY_NAME in .env.
     */
    'company_name' => env('CRC_COMPANY_NAME', 'Enjay IT Solutions Limited'),

];
