<?php
/**
 * Safari photos supplied by the owner (assets/img/safari) and the content they illustrate.
 * Texts describe only what the photos show; schedule and price are confirmed on WhatsApp.
 */
$img = fn(string $name): string => 'assets/img/safari/' . $name . '.jpg';

return [
    'trip' => [
        'category' => 'safari',
        'cover' => $img('quad-mountains'),
        'gallery' => array_map($img, ['quad-group', 'quad-line', 'quad-palms', 'camels', 'bedouin-bread', 'jeeps', 'jeep-convoy']),
        'ar' => [
            'title' => 'رحلة سفاري',
            'short_description' => 'مغامرة في صحراء الغردقة: موتوسيكلات رباعية (كواد) وسط الجبال، سيارات جيب، ركوب الجمال، وخبز بدوي على الطريقة التقليدية.',
            'description' => "انطلق معنا إلى صحراء الغردقة بين الرمال الذهبية والجبال.\n\nتقود الموتوسيكلات الرباعية (كواد) في مجموعة مع مرشد، وتتنقل بسيارات الجيب، وتركب الجمال، وتجرب خبز العيش البدوي بنفسك على الطريقة التقليدية.\n\nتواصل معنا على واتساب لمعرفة البرنامج والمواعيد والأسعار وتأكيد الحجز.",
            'location' => 'صحراء الغردقة',
        ],
        'en' => [
            'title' => 'Desert Safari',
            'short_description' => 'An adventure in the Hurghada desert: quad bikes among the mountains, 4x4 jeeps, camel rides and traditional Bedouin bread.',
            'description' => "Head out with us into the Hurghada desert, among golden sand and mountains.\n\nRide quad bikes in a guided group, travel by jeep, ride camels and try baking Bedouin bread yourself the traditional way.\n\nContact us on WhatsApp for the programme, times and prices and to confirm your booking.",
            'location' => 'Hurghada desert',
        ],
        'de' => [
            'title' => 'Wüstensafari',
            'short_description' => 'Abenteuer in der Wüste von Hurghada: Quads zwischen den Bergen, Jeeps, Kamelreiten und traditionelles Beduinenbrot.',
            'description' => "Fahren Sie mit uns in die Wüste von Hurghada – zwischen goldenem Sand und Bergen.\n\nSie fahren Quad in einer geführten Gruppe, sind mit dem Jeep unterwegs, reiten auf Kamelen und backen selbst Beduinenbrot nach traditioneller Art.\n\nKontaktieren Sie uns per WhatsApp für Programm, Zeiten und Preise und zur Buchungsbestätigung.",
            'location' => 'Wüste von Hurghada',
        ],
        'ru' => [
            'title' => 'Сафари по пустыне',
            'short_description' => 'Приключение в пустыне Хургады: квадроциклы среди гор, джипы, катание на верблюдах и традиционный бедуинский хлеб.',
            'description' => "Отправляйтесь с нами в пустыню Хургады — золотой песок и горы.\n\nВы прокатитесь на квадроциклах в группе с гидом, поедете на джипах, покатаетесь на верблюдах и сами испечёте бедуинский хлеб по традиционному рецепту.\n\nНапишите нам в WhatsApp, чтобы узнать программу, время и цены и подтвердить бронирование.",
            'location' => 'Пустыня Хургады',
        ],
        'es' => [
            'title' => 'Safari por el desierto',
            'short_description' => 'Aventura en el desierto de Hurghada: quads entre montañas, jeeps 4x4, paseo en camello y pan beduino tradicional.',
            'description' => "Ven con nosotros al desierto de Hurghada, entre arena dorada y montañas.\n\nConduce quads en grupo con guía, viaja en jeep, monta en camello y prepara tú mismo pan beduino a la manera tradicional.\n\nEscríbenos por WhatsApp para conocer el programa, los horarios y los precios y confirmar tu reserva.",
            'location' => 'Desierto de Hurghada',
        ],
    ],
    'places' => [
        [
            'image' => $img('quad-mountains'), 'sort' => 2,
            'ar' => ['name' => 'سفاري الكواد في الصحراء', 'description' => 'قيادة الموتوسيكلات الرباعية وسط الرمال الذهبية وجبال الصحراء الشرقية.'],
            'en' => ['name' => 'Quad Safari in the Desert', 'description' => 'Riding quad bikes across golden sand towards the Eastern Desert mountains.'],
            'de' => ['name' => 'Quad-Safari in der Wüste', 'description' => 'Mit dem Quad über goldenen Sand zu den Bergen der Östlichen Wüste.'],
            'ru' => ['name' => 'Сафари на квадроциклах', 'description' => 'Поездка на квадроциклах по золотому песку к горам Восточной пустыни.'],
            'es' => ['name' => 'Safari en quad por el desierto', 'description' => 'En quad sobre la arena dorada hacia las montañas del desierto oriental.'],
        ],
        [
            'image' => $img('camels'), 'sort' => 4,
            'ar' => ['name' => 'ركوب الجمال', 'description' => 'جولة على ظهور الجمال في الصحراء مع البدو.'],
            'en' => ['name' => 'Camel Ride', 'description' => 'A camel ride through the desert with Bedouin guides.'],
            'de' => ['name' => 'Kamelreiten', 'description' => 'Ein Ritt auf Kamelen durch die Wüste mit Beduinen.'],
            'ru' => ['name' => 'Катание на верблюдах', 'description' => 'Прогулка на верблюдах по пустыне вместе с бедуинами.'],
            'es' => ['name' => 'Paseo en camello', 'description' => 'Un paseo en camello por el desierto con guías beduinos.'],
        ],
        [
            'image' => $img('jeeps'), 'sort' => 6,
            'ar' => ['name' => 'سيارات الجيب في الصحراء', 'description' => 'سيارات دفع رباعي تنقلك بين جبال وصخور الصحراء الشرقية.'],
            'en' => ['name' => 'Desert Jeeps', 'description' => '4x4 jeeps that take you among the mountains and rocks of the Eastern Desert.'],
            'de' => ['name' => 'Jeeps in der Wüste', 'description' => 'Geländewagen bringen Sie zwischen die Berge und Felsen der Östlichen Wüste.'],
            'ru' => ['name' => 'Джипы в пустыне', 'description' => 'Внедорожники везут вас среди гор и скал Восточной пустыни.'],
            'es' => ['name' => 'Jeeps en el desierto', 'description' => 'Todoterrenos que te llevan entre las montañas y rocas del desierto oriental.'],
        ],
        [
            'image' => $img('bedouin-bread'), 'sort' => 8,
            'ar' => ['name' => 'الخبز البدوي', 'description' => 'جرّب فرد وخبز العيش البدوي بنفسك على الطريقة التقليدية.'],
            'en' => ['name' => 'Bedouin Bread', 'description' => 'Roll out and bake Bedouin bread yourself the traditional way.'],
            'de' => ['name' => 'Beduinenbrot', 'description' => 'Rollen und backen Sie selbst Beduinenbrot nach traditioneller Art.'],
            'ru' => ['name' => 'Бедуинский хлеб', 'description' => 'Раскатайте и испеките бедуинский хлеб сами по традиционному рецепту.'],
            'es' => ['name' => 'Pan beduino', 'description' => 'Estira y hornea tú mismo pan beduino a la manera tradicional.'],
        ],
    ],
];
