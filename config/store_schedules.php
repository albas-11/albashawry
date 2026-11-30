<?php

/**
 * Working hours of the specialists in each branch (from the shifts sheet).
 * Used to fill the booking calendar of every branch automatically.
 *
 * - days_ahead   : the calendar always keeps at least this many days ahead (today included)
 * - slot_minutes : length of one appointment (a branch can override it in its own schedule)
 * - closed_weekdays : 0 = Sunday ... 5 = Friday ... 6 = Saturday. Friday is closed.
 *
 * - stores : store id => list of specialists.
 *            Each specialist = list of shifts [from, to] (24-hour format).
 *            Places in one appointment time = number of specialists working at that time.
 */
return [

    'timezone' => 'Asia/Riyadh',

    'days_ahead' => 14,

    'slot_minutes' => 30,

    'closed_weekdays' => [5],

    'stores' => [

        // 2 - Jazan Boulevard  (sheet: Gizan 28)
        2 => [
            [['10:00', '13:00'], ['17:00', '23:00']],
        ],

        // 3, 4, 5 - the three Dammam branches use the Dammam hours of the sheet (1st Street Dammam 22)
        3 => [
            [['10:30', '13:30'], ['17:00', '23:00']],
        ],
        4 => [
            [['10:30', '13:30'], ['17:00', '23:00']],
        ],
        5 => [
            [['10:30', '13:30'], ['17:00', '23:00']],
        ],

        // 6 - Yanbu  (sheet: Yanbu 20)
        6 => [
            [['10:00', '12:00'], ['16:00', '23:00']],
        ],

        // 7 - Al Khobar Corniche: ONE specialist, the whole day without a break
        7 => [
            [['09:30', '23:00']],
        ],

        // 8 - Al Khobar King Khaled St  (sheet: Kho. K.Khalid Street 01)
        8 => [
            [['09:30', '11:30'], ['16:00', '23:00']],
        ],

        // 9 - Al Jubail Fanateer  (sheet: Jub Industry 09)
        9 => [
            [['09:30', '11:30'], ['16:00', '23:00']],
        ],

        // 10 - Al Jubail AL Balad  (sheet: Jub Centro 11)
        10 => [
            [['09:30', '12:00'], ['16:00', '22:30']],
        ],

        // 11 - Al-Ahsa  (sheet: Hassa 18)
        11 => [
            [['09:30', '11:30'], ['16:00', '23:00']],
        ],

        // 12 - Al Qatif  (sheet: Qatif 03)
        12 => [
            [['10:00', '12:30'], ['16:00', '22:30']],
        ],

        // Sheet branches that have no store on the website yet (not used):
        //   Faisliya 25, Seiko 02, Tahlia 19, Tabouk
    ],
];