<?php

return [
	'plex'         => env('IS_PLEX', false),
	'url'          => env('PLEX_URL', 'https://app.plex-crm.ru/api/v3/contact/form'),
	'bearer_token' => env('PLEX_BEARER', ''),
	'dealer_id'    => env('PLEX_DEALER_ID'),
	'website_id'   => env('PLEX_WEBSITE_ID'),
];