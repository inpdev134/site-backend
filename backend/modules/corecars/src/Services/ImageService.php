<?php
declare(strict_types=1);


namespace Advensys\Corecar\Services;

use Throwable;

class ImageService
{
	private const ENCRYPT_METHOD = 'aes-256-ctr';
	private static string $salt = '$*FKMl4gt490_()35Fmelk;m34l;f:"LA_)35erg,УУре_)IEfM< $*(%5ergfertj';
	private static string $iv   = 'LKJe494gt48M: F304-gt49090_()W<>gfeEF:" WF?><)(;m34l;f:"LA_)#_$*#F$:KJEF(ре_)I*#MEFW%%5eKOPF';
	
	public static function encryptAdsys(string $domain, string $value, string $conversation, string $type = 'car_uuid') : string {
		
		$encryptionKey = substr(hash('sha512', $domain.self::$salt), 0 , 16);
		
		$stringToEncrypt = match (true) {
			$type == 'car_uuid' => sprintf('%s__%s', $value, $conversation),
			default => sprintf('%s__%s__%s', $value, $conversation, $type),
		};
		
		$nonceSize = openssl_cipher_iv_length(self::ENCRYPT_METHOD);
		$nonce = substr(hash('sha512',self::$iv.$value), 0, $nonceSize);
		
		return self::base62_encode(
			$nonce.openssl_encrypt($stringToEncrypt, self::ENCRYPT_METHOD, $encryptionKey ,OPENSSL_RAW_DATA , $nonce )
		);
		
	}
	
	private static function base62_encode(string $data): string
	{
		$outstring = '';
		$len       = strlen($data);
		for ($i = 0; $i < $len; $i += 8) {
			$chunk  = substr($data, $i, 8);
			$outlen = ceil((strlen($chunk) * 8) / 6);
			$x      = bin2hex($chunk);
			$number = ltrim($x, '0');
			if ($number === '') $number = '0';
			$w         = gmp_strval(gmp_init($number, 16), 62);
			$pad       = str_pad($w, (int)$outlen, '0', STR_PAD_LEFT);
			$outstring .= $pad;
		}
		return $outstring;
	}
}
