<?php
/**
 * Orange Bay photos supplied by the owner (assets/img/orange-bay) and the content they illustrate.
 * Texts describe only what the photos show; schedule and price are confirmed on WhatsApp.
 */
$img = fn(string $name): string => 'assets/img/orange-bay/' . $name . '.jpg';

return [
    'trip' => [
        'category' => 'sea',
        'cover' => $img('beach-sign'),
        'gallery' => array_map($img, ['giftun-sign', 'swings', 'pier-view', 'sea-swing-couple', 'snorkeling', 'boats-snorkel',
            'fish-snorkel', 'yacht-bow', 'yacht', 'sun-deck', 'beach-lounge', 'seafood-lunch', 'boat-bbq', 'entrance-stairs']),
        'ar' => [
            'title' => 'رحلة أورانج باي',
            'short_description' => 'رحلة باليخت إلى أورانج باي في محمية جزيرة الجفتون: مياه فيروزية، سنوركل بين الشعاب والأسماك الملونة، وشاطئ رملي أبيض.',
            'description' => "نبحر باليخت إلى أورانج باي في محمية جزيرة الجفتون الطبيعية، بمياهها الفيروزية وشاطئها الرملي الأبيض ومراجيحها الشهيرة وسط البحر.\n\nخلال الرحلة تستمتع بالسنوركل بين الشعاب المرجانية والأسماك الملونة، والاسترخاء على سطح اليخت أو على الشاطئ، مع مشويات ومأكولات بحرية على متن اليخت.\n\nتواصل معنا على واتساب لمعرفة البرنامج والمواعيد والأسعار وتأكيد الحجز.",
            'location' => 'جزيرة الجفتون',
        ],
        'en' => [
            'title' => 'Orange Bay Trip',
            'short_description' => 'A yacht trip to Orange Bay in Giftun Island National Park: turquoise water, snorkelling among reefs and colourful fish, and a white sandy beach.',
            'description' => "We sail by yacht to Orange Bay in Giftun Island National Park, with its turquoise water, white sandy beach and famous swings in the sea.\n\nEnjoy snorkelling among coral reefs and colourful fish, relax on the sun deck or on the beach, with grilled food and seafood on board.\n\nContact us on WhatsApp for the programme, times and prices and to confirm your booking.",
            'location' => 'Giftun Island',
        ],
        'de' => [
            'title' => 'Ausflug nach Orange Bay',
            'short_description' => 'Mit der Yacht nach Orange Bay im Giftun-Nationalpark: türkisblaues Wasser, Schnorcheln an Riffen mit bunten Fischen und weißer Sandstrand.',
            'description' => "Wir fahren mit der Yacht nach Orange Bay im Giftun-Insel-Nationalpark – mit türkisblauem Wasser, weißem Sandstrand und den berühmten Schaukeln im Meer.\n\nGenießen Sie das Schnorcheln an Korallenriffen mit bunten Fischen, entspannen Sie auf dem Sonnendeck oder am Strand, mit Gegrilltem und Meeresfrüchten an Bord.\n\nKontaktieren Sie uns per WhatsApp für Programm, Zeiten und Preise und zur Buchungsbestätigung.",
            'location' => 'Giftun-Insel',
        ],
        'ru' => [
            'title' => 'Поездка на Orange Bay',
            'short_description' => 'Прогулка на яхте в Orange Bay в национальном парке острова Гифтун: бирюзовая вода, снорклинг среди рифов и ярких рыб, белый песчаный пляж.',
            'description' => "Мы отправляемся на яхте в Orange Bay в национальном парке острова Гифтун — бирюзовая вода, белый песчаный пляж и знаменитые качели прямо в море.\n\nВас ждёт снорклинг среди коралловых рифов и ярких рыб, отдых на солнечной палубе или на пляже, а также блюда на гриле и морепродукты на борту.\n\nНапишите нам в WhatsApp, чтобы узнать программу, время и цены и подтвердить бронирование.",
            'location' => 'Остров Гифтун',
        ],
        'es' => [
            'title' => 'Excursión a Orange Bay',
            'short_description' => 'Excursión en yate a Orange Bay, en el Parque Nacional de la isla Giftun: aguas turquesa, esnórquel entre arrecifes y peces de colores, y playa de arena blanca.',
            'description' => "Navegamos en yate hasta Orange Bay, en el Parque Nacional de la isla Giftun, con sus aguas turquesa, su playa de arena blanca y sus famosos columpios en el mar.\n\nDisfruta del esnórquel entre arrecifes de coral y peces de colores y relájate en la cubierta solar o en la playa, con parrillada y mariscos a bordo.\n\nEscríbenos por WhatsApp para conocer el programa, los horarios y los precios y confirmar tu reserva.",
            'location' => 'Isla Giftun',
        ],
    ],
    'places' => [
        [
            'image' => $img('giftun-sign'),
            'ar' => ['name' => 'أورانج باي — محمية جزيرة الجفتون', 'description' => 'مدخل أورانج باي داخل محمية جزيرة الجفتون الطبيعية، أشهر وجهة بحرية في الغردقة.'],
            'en' => ['name' => 'Orange Bay — Giftun Island National Park', 'description' => 'The entrance to Orange Bay inside Giftun Island National Park, Hurghada’s best-known sea destination.'],
            'de' => ['name' => 'Orange Bay – Giftun-Nationalpark', 'description' => 'Der Eingang zur Orange Bay im Giftun-Insel-Nationalpark, Hurghadas bekanntestem Ziel auf dem Meer.'],
            'ru' => ['name' => 'Orange Bay — национальный парк Гифтун', 'description' => 'Вход в Orange Bay на территории национального парка острова Гифтун — самое известное морское место Хургады.'],
            'es' => ['name' => 'Orange Bay — Parque Nacional Giftun', 'description' => 'La entrada a Orange Bay, dentro del Parque Nacional de la isla Giftun, el destino marítimo más conocido de Hurghada.'],
        ],
        [
            'image' => $img('swings'),
            'ar' => ['name' => 'مراجيح أورانج باي', 'description' => 'المراجيح الخشبية وسط المياه الفيروزية، أشهر مكان للتصوير في الجزيرة.'],
            'en' => ['name' => 'Orange Bay Swings', 'description' => 'Wooden swings standing in turquoise water — the island’s most photographed spot.'],
            'de' => ['name' => 'Schaukeln von Orange Bay', 'description' => 'Holzschaukeln im türkisblauen Wasser – das beliebteste Fotomotiv der Insel.'],
            'ru' => ['name' => 'Качели Orange Bay', 'description' => 'Деревянные качели в бирюзовой воде — самое фотографируемое место острова.'],
            'es' => ['name' => 'Columpios de Orange Bay', 'description' => 'Columpios de madera en medio del agua turquesa, el rincón más fotografiado de la isla.'],
        ],
        [
            'image' => $img('pier-view'),
            'ar' => ['name' => 'شاطئ ومرسى أورانج باي', 'description' => 'رمال بيضاء ومظلات من سعف النخيل ومرسى خشبي ممتد في البحر.'],
            'en' => ['name' => 'Orange Bay Beach and Pier', 'description' => 'White sand, palm-leaf parasols and a wooden pier stretching into the sea.'],
            'de' => ['name' => 'Strand und Steg von Orange Bay', 'description' => 'Weißer Sand, Sonnenschirme aus Palmblättern und ein Holzsteg weit ins Meer hinaus.'],
            'ru' => ['name' => 'Пляж и пирс Orange Bay', 'description' => 'Белый песок, зонтики из пальмовых листьев и деревянный пирс, уходящий в море.'],
            'es' => ['name' => 'Playa y muelle de Orange Bay', 'description' => 'Arena blanca, sombrillas de hoja de palma y un muelle de madera que se adentra en el mar.'],
        ],
        [
            'image' => $img('snorkeling'),
            'ar' => ['name' => 'السنوركل في الجفتون', 'description' => 'سباحة فوق الشعاب المرجانية في مياه صافية ضمن رحلة أورانج باي.'],
            'en' => ['name' => 'Snorkelling at Giftun', 'description' => 'Swimming over coral reefs in clear water on the Orange Bay trip.'],
            'de' => ['name' => 'Schnorcheln bei Giftun', 'description' => 'Schwimmen über Korallenriffen in klarem Wasser beim Ausflug nach Orange Bay.'],
            'ru' => ['name' => 'Снорклинг у Гифтуна', 'description' => 'Плавание над коралловыми рифами в прозрачной воде во время поездки на Orange Bay.'],
            'es' => ['name' => 'Esnórquel en Giftun', 'description' => 'Nado sobre arrecifes de coral en aguas cristalinas durante la excursión a Orange Bay.'],
        ],
        [
            'image' => $img('yacht-bow'),
            'ar' => ['name' => 'الإبحار إلى الجفتون', 'description' => 'اليخت في طريقه إلى جزيرة الجفتون وسط مياه البحر الأحمر الفيروزية.'],
            'en' => ['name' => 'Sailing to Giftun', 'description' => 'The yacht on its way to Giftun Island across the turquoise Red Sea.'],
            'de' => ['name' => 'Fahrt nach Giftun', 'description' => 'Die Yacht auf dem Weg zur Giftun-Insel über das türkisblaue Rote Meer.'],
            'ru' => ['name' => 'Путь к Гифтуну', 'description' => 'Яхта на пути к острову Гифтун по бирюзовому Красному морю.'],
            'es' => ['name' => 'Rumbo a Giftun', 'description' => 'El yate rumbo a la isla Giftun por el turquesa mar Rojo.'],
        ],
        [
            'image' => $img('boats-snorkel'),
            'ar' => ['name' => 'أسماك البحر الأحمر', 'description' => 'أسماك ملونة تحت اليخوت مباشرة، تراها بمجرد النزول إلى الماء.'],
            'en' => ['name' => 'Red Sea Fish', 'description' => 'Colourful fish right beneath the yachts, visible as soon as you enter the water.'],
            'de' => ['name' => 'Fische im Roten Meer', 'description' => 'Bunte Fische direkt unter den Yachten – sichtbar, sobald Sie ins Wasser gehen.'],
            'ru' => ['name' => 'Рыбы Красного моря', 'description' => 'Яркие рыбы прямо под яхтами — их видно, как только заходишь в воду.'],
            'es' => ['name' => 'Peces del mar Rojo', 'description' => 'Peces de colores justo debajo de los yates, visibles nada más entrar al agua.'],
        ],
        [
            'image' => $img('beach-sign'),
            'ar' => ['name' => 'شاطئ أورانج باي', 'description' => 'رمال ناعمة وجلسات ملونة على البحر مباشرة بين جبال الجزيرة.'],
            'en' => ['name' => 'Orange Bay Beach', 'description' => 'Soft sand and colourful seating right on the water, framed by the island’s hills.'],
            'de' => ['name' => 'Strand von Orange Bay', 'description' => 'Feiner Sand und bunte Sitzplätze direkt am Wasser, umrahmt von den Hügeln der Insel.'],
            'ru' => ['name' => 'Пляж Orange Bay', 'description' => 'Мягкий песок и яркие места для отдыха у самой воды на фоне холмов острова.'],
            'es' => ['name' => 'Playa de Orange Bay', 'description' => 'Arena fina y asientos de colores junto al agua, rodeados por las colinas de la isla.'],
        ],
        [
            'image' => $img('sun-deck'),
            'ar' => ['name' => 'سطح اليخت', 'description' => 'استرخاء تحت الشمس على سطح اليخت بين السباحة والسنوركل.'],
            'en' => ['name' => 'Yacht Sun Deck', 'description' => 'Relaxing in the sun on the yacht deck between swims and snorkelling.'],
            'de' => ['name' => 'Sonnendeck der Yacht', 'description' => 'Entspannen in der Sonne auf dem Yachtdeck zwischen Schwimmen und Schnorcheln.'],
            'ru' => ['name' => 'Солнечная палуба яхты', 'description' => 'Отдых на солнце на палубе яхты между купанием и снорклингом.'],
            'es' => ['name' => 'Cubierta solar del yate', 'description' => 'Relax al sol en la cubierta del yate entre baño y esnórquel.'],
        ],
        [
            'image' => $img('beach-lounge'),
            'ar' => ['name' => 'جلسات شاطئ أورانج باي', 'description' => 'جلسات مريحة تحت مظلات سعف النخيل بإطلالة على البحر.'],
            'en' => ['name' => 'Orange Bay Beach Lounge', 'description' => 'Comfortable seating under palm-leaf parasols with a view of the sea.'],
            'de' => ['name' => 'Strandlounge von Orange Bay', 'description' => 'Bequeme Sitzplätze unter Palmblatt-Schirmen mit Blick aufs Meer.'],
            'ru' => ['name' => 'Пляжная зона Orange Bay', 'description' => 'Удобные места под зонтиками из пальмовых листьев с видом на море.'],
            'es' => ['name' => 'Zona de descanso de Orange Bay', 'description' => 'Asientos cómodos bajo sombrillas de hoja de palma con vista al mar.'],
        ],
    ],
];
