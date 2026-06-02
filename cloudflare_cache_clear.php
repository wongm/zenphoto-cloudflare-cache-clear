<?php

$plugin_is_filter = 400 | CLASS_PLUGIN;
$plugin_description = gettext("Triggers cache invalidation on Cloudflare.");
$plugin_author = "Marcus Wong";
$plugin_category = gettext('Admin');
$option_interface = 'cloudflareCacheClearOptions';

//zp_register_filter('admin_utilities_buttons', 'cloudflareCacheClear::overviewbutton');
//zp_register_filter('show_change', 'cloudflareCacheClear::clearOnPublish');

class cloudflareCacheClearOptions {

	function __construct() {
		setOptionDefault('cloudflareCacheClearZoneId', '');
		setOptionDefault('cloudflareCacheClearApiToken', '');
	}

	function getOptionsSupported() {
		return array(
				gettext('Cloudflare Zone ID') => array(
						'key' => 'cloudflareCacheClearZoneId',
						'type' => OPTION_TYPE_TEXTBOX,
						'desc' => gettext("Zone ID for this website on Cloudflare")),
				gettext('Cloudflare API Key') => array(
						'key' => 'cloudflareCacheClearApiToken',
						'type' => OPTION_TYPE_TEXTBOX,
						'desc' => gettext("API key created in Cloudflare, with 'Cache Purge' permission"))
		);
	}

	function handleOption($option, $currentValue) {
		
	}
}

class cloudflare_cache_clear {

	static function clearCloudflareCache() {
		$prefixesToPurge = [];

		// 2. Loop through and append the folders
		global $unpublishedImageFolders;
		foreach ($unpublishedImageFolders as $key => $value) {
			$prefixesToPurge[] = $_SERVER['SERVER_NAME'] . "/" . $value['folder'];
		}

		// 3. Append the standalone page prefix
		$prefixesToPurge[] = $_SERVER['SERVER_NAME'] . "/page";
		
		echo "Starting Cloudflare Cache Purge<br>";
		
		$zoneId =  getOption('cloudflareCacheClearZoneId');
		$apiToken =  getOption('cloudflareCacheClearApiToken');

		$urlsToPurge = [
			"https://" . $_SERVER['SERVER_NAME']
		];

		// 1. Purge by Prefixes
		if (!empty($prefixesToPurge)) {
			echo "Purging albums...<pre>";
			print_r($prefixesToPurge);
			echo "</pre><br>";
			$prefixPayload = ['prefixes' => $prefixesToPurge];
			$prefixResult = cloudflare_cache_clear::purgeCloudflareCache($zoneId, $apiToken, $prefixPayload);
			
			print_r($prefixResult);
		}

		// 2. Purge by Exact URLs
		if (!empty($urlsToPurge)) {
			echo "Purging specific URLs...<pre>";
			print_r($urlsToPurge);
			echo "</pre><br>";
			$urlPayload = ['files' => $urlsToPurge];
			$urlResult = cloudflare_cache_clear::purgeCloudflareCache($zoneId, $apiToken, $urlPayload);
			
			print_r($urlResult);
		}
		echo "<br>Done!<br>";
	}
	
	/**
	 * Sends a purge request to the Cloudflare API
	 * * @param string $zoneId The Cloudflare Zone ID
	 * @param string $apiToken The Cloudflare API Token
	 * @param array $payload The request body data
	 * @return array The API response
	 */
	static function purgeCloudflareCache(string $zoneId, string $apiToken, array $payload): array {
		$url = "https://api.cloudflare.com/client/v4/zones/{$zoneId}/purge_cache";
		
		echo "URL: $url<BR>";
		
		$ch = curl_init($url);
		
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_POST, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
		curl_setopt($ch, CURLOPT_HTTPHEADER, [
			"Authorization: Bearer {$apiToken}",
			"Content-Type: application/json"
		]);
		
		$response = curl_exec($ch);
		$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		
		if (curl_errno($ch)) {
			$error_msg = curl_error($ch);
			curl_close($ch);
			return ['success' => false, 'error' => "cURL Error: {$error_msg}"];
		}
		
		curl_close($ch);
		
		$responseData = json_decode($response, true);// If the API failed, print the internal Cloudflare error messages
		if ($httpCode !== 200 && isset($responseData['errors'])) {
			echo "Cloudflare API Error (HTTP $httpCode):\n";
			foreach ($responseData['errors'] as $error) {
				echo " - Code [" . $error['code'] . "]: " . $error['message'] . "\n";
			}
		}
		return [
			'http_code' => $httpCode,
			'data' => $responseData
		];
	}

}