<?php

/*
 * Validācijas kļūdu paziņojumi latviski (tikai lietotnē izmantotie noteikumi).
 * Pārējie, ja vajadzīgi, tiek ņemti no Laravel noklusētajiem (angliski).
 */
return [
    'alpha_dash' => 'Laukā ":attribute" drīkst būt tikai latīņu burti, cipari, "-" un "_".',
    'confirmed' => 'Lauka ":attribute" apstiprinājums nesakrīt.',
    'current_password' => 'Parole nav pareiza.',
    'email' => 'Laukā ":attribute" jābūt derīgai e-pasta adresei.',
    'in' => 'Izvēlētā ":attribute" vērtība nav derīga.',
    'max' => [
        'string' => 'Lauks ":attribute" nedrīkst būt garāks par :max simboliem.',
    ],
    'min' => [
        'string' => 'Laukam ":attribute" jābūt vismaz :min simbolus garam.',
    ],
    'password' => [
        'letters' => 'Parolē jābūt vismaz vienam burtam.',
        'mixed' => 'Parolē jābūt vismaz vienam lielajam un vienam mazajam burtam.',
        'numbers' => 'Parolē jābūt vismaz vienam ciparam.',
        'symbols' => 'Parolē jābūt vismaz vienam simbolam (piem., ! ? # %).',
        'uncompromised' => 'Šī parole ir atrasta publiskās datu noplūdēs. Lūdzu, izvēlieties citu paroli.',
    ],
    'regex' => 'Lauka ":attribute" formāts nav derīgs.',
    'required' => 'Lauks ":attribute" ir obligāts.',
    'string' => 'Laukam ":attribute" jābūt tekstam.',
    'unique' => 'Šāds ":attribute" jau ir aizņemts.',

    'custom' => [
        'phone' => [
            'regex' => 'Tālrunim jābūt 8–20 cipariem, drīkst sākties ar "+" un saturēt atstarpes.',
        ],
    ],

    'attributes' => [
        'username' => 'lietotājvārds',
        'email' => 'e-pasts',
        'password' => 'parole',
        'current_password' => 'pašreizējā parole',
        'phone' => 'tālrunis',
        'subject' => 'temats',
        'category' => 'kategorija',
        'priority' => 'prioritāte',
        'message' => 'ziņojums',
        'status' => 'statuss',
    ],
];
