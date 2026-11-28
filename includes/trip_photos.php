<?php
/**
 * Photos for the owner's trips and services, keyed by category + Arabic title.
 * Free stock photos from Unsplash (Unsplash License: free for commercial use, no attribution required),
 * stored in assets/img/trips/ so the site does not depend on an outside host.
 * Applied once by add_trip_photos() (schema v7), and only to trips that have no photos yet.
 */
$p = fn(string $name): string => "assets/img/trips/$name.jpg";

return [
    'massage|مساج فرعوني بالزيوت الطبيعية' => [$p('pharaonic-massage-1'), $p('pharaonic-massage-2'), $p('pharaonic-massage-3')],
    'sea|رحلة جزيرة الجفتون'                 => [$p('giftun-1'), $p('giftun-2'), $p('giftun-3'), $p('giftun-4')],
    'sea|رحلة الدولفين هاوس'                 => [$p('dolphin-house-1'), $p('dolphin-house-2'), $p('dolphin-house-3')],
    'day|رحلة كامب روكي السحري'              => [$p('camp-rocky-1'), $p('camp-rocky-2'), $p('camp-rocky-3'), $p('camp-rocky-4')],
    'sea|رحلة سي سكوب'                       => [$p('sea-scope-1'), $p('sea-scope-2'), $p('sea-scope-3')],
    'city|رحلة متحف الغردقة'                 => [$p('hurghada-museum-1'), $p('hurghada-museum-2'), $p('hurghada-museum-3')],
    'massage|مساج بزيت طبيعي'                => [$p('natural-oil-massage-1'), $p('natural-oil-massage-2')],
    'beauty|بيوتي'                           => [$p('beauty-1'), $p('beauty-2'), $p('beauty-3')],
];
