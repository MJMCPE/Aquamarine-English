<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

namespace pocketmine\network\mcpe;

use pocketmine\network\mcpe\protocol\LoginPacket;
use pocketmine\network\mcpe\{JwtException, JwtUtils};
use pocketmine\Player;
use pocketmine\scheduler\AsyncTask;
use pocketmine\Server;
use function assert;
use function base64_decode;
use function chr;
use function explode;
use function json_decode;
use function ltrim;
use function openssl_verify;
use function ord;
use function str_split;
use function strlen;
use function time;
use function wordwrap;
use function igbinary_serialize;
use function igbinary_unserialize;
use const OPENSSL_ALGO_SHA384;

class VerifyLoginTask extends AsyncTask{

	public const MOJANG_ROOT_PUBLIC_KEY = "MHYwEAYHKoZIzj0CAQYFK4EEACIDYgAE8ELkixyLcwlZryUQcu1TvPOmI2B7vX83ndnWRUaXm74wFfa5f/lwQNTfrLVHa2PmenpGI6JhIMUJaWZrjmMj90NoKNFSNBuKdm8rYiXsfaz3K36x/1U26HpG0ZxK/V1V";

	private const CLOCK_DRIFT_MAX = 60;

	private string $clientDataJwt;
	private ?string $clientPublicKey = null;
	private string $chain;

	/**
	 * @var string|null
	 * Whether the keychain signatures were validated correctly. This will be set to an error message if any link in the
	 * keychain is invalid for whatever reason (bad signature, not in nbf-exp window, etc). If this is non-null, the
	 * keychain might have been tampered with. The player will always be disconnected if this is non-null.
	 */
	private ?string $error = "Unknown";
	/**
	 * @var bool
	 * Whether the player is logged into Xbox Live. This is true if any link in the keychain is signed with the Mojang
	 * root public key.
	 */
	private bool $authenticated = false;

	public function __construct(LoginPacket $packet, \Closure $onCompletion){
		$this->clientDataJwt = $packet->clientDataJwt;
		$this->chain = igbinary_serialize($packet->chainData["chain"]);
		$this->storeLocal($onCompletion);
	}

	public function onRun(): void{
		try{
			$this->clientPublicKey = $this->validateChain();
			$this->error = null;
		}catch(VerifyLoginException $e){
			$this->error = $e->getMessage();
		}
	}

	private function validateChain(): string{
		$chain = igbinary_unserialize($this->chain);

		$currentKey = null;
		$first = true;

		foreach($chain as $jwt){
			$this->validateToken($jwt, $currentKey, $first);
			$first = false;
		}

		$clientKey = $currentKey;

		$this->validateToken($this->clientDataJwt, $currentKey);

		return $clientKey;
	}

	/**
	 * @param string      $jwt
	 * @param null|string $currentPublicKey
	 * @param bool        $first
	 *
	 * @throws VerifyLoginException if errors are encountered
	 */
	 private function validateToken(string $jwt, ?string &$currentPublicKey, bool $first = false): void{
 		$rawParts = explode('.', $jwt);
 		if(count($rawParts) !== 3){
 			throw new VerifyLoginException("Wrong number of JWT parts, expected 3, got " . count($rawParts));
 		}
 		[$headB64, $payloadB64, $sigB64] = $rawParts;

 		$headers = json_decode(base64_decode(strtr($headB64, '-_', '+/'), true), true);

 		if($currentPublicKey === null){
 			if(!$first){
 				throw new VerifyLoginException("Previous keychain link does not have expected public key.");
 			}

 			//First link, check that it is self-signed
 			$currentPublicKey = $headers["x5u"];
 		}elseif($headers["x5u"] !== $currentPublicKey){
 			//Fast path: if the header key doesn't match what we expected, the signature isn't going to validate anyway
 			throw new VerifyLoginException("Failed to verify keychain link signature.");
 		}

		try{
			$signingKeyOpenSSL = JwtUtils::parseDerPublicKey(base64_decode($headers["x5u"], true));
		}catch(JwtException $e){
			//TODO: we shouldn't be showing this internal information to the client
			throw new VerifyLoginException("Invalid JWT public key: " . $e->getMessage());
		}

		try{
			if(!JwtUtils::verify($jwt, $signingKeyOpenSSL)){
				throw new VerifyLoginException("Invalid JWT signature");
			}
		}catch(JwtException $e){
			throw new VerifyLoginException($e->getMessage());
		}

 		$plainSignature = base64_decode(strtr($sigB64, '-_', '+/'), true);

 		//OpenSSL wants a DER-encoded signature, so we extract R and S from the plain signature and crudely serialize it.

 		if(strlen($plainSignature) !== 96){
 			throw new VerifyLoginException("Wrong signature length, expected 96, got " . strlen($plainSignature));
 		}

 		[$rString, $sString] = str_split($plainSignature, 48);

 		$rString = ltrim($rString, "\x00");
 		if(ord($rString[0]) >= 128){ //Would be considered signed, pad it with an extra zero
 			$rString = "\x00" . $rString;
 		}

 		$sString = ltrim($sString, "\x00");
 		if(ord($sString[0]) >= 128){ //Would be considered signed, pad it with an extra zero
 			$sString = "\x00" . $sString;
 		}

 		//0x02 = Integer ASN.1 tag
 		$sequence = "\x02" . chr(strlen($rString)) . $rString . "\x02" . chr(strlen($sString)) . $sString;
 		//0x30 = Sequence ASN.1 tag
 		$derSignature = "\x30" . chr(strlen($sequence)) . $sequence;

 		$v = openssl_verify("$headB64.$payloadB64", $derSignature, "-----BEGIN PUBLIC KEY-----\n" . wordwrap($currentPublicKey, 64, "\n", true) . "\n-----END PUBLIC KEY-----\n", OPENSSL_ALGO_SHA384);
 		if($v !== 1){
 			throw new VerifyLoginException("Failed to verify keychain link signature.");
 		}

 		if($currentPublicKey === self::MOJANG_ROOT_PUBLIC_KEY){
 			$this->authenticated = true; //we're signed into xbox live
 		}

 		$claims = json_decode(base64_decode(strtr($payloadB64, '-_', '+/'), true), true);

 		$time = time();
 		if(isset($claims["nbf"]) and $claims["nbf"] > $time + self::CLOCK_DRIFT_MAX){
			throw new VerifyLoginException("Убедитесь что на вашем устройстве, часовой пояс и время выставлены автоматически/из сети.");
 		}

		/*if(isset($claims["nbf"])){
			print_r([
				"nbf",
				floor(($time - $claims["nbf"])/60/60) . " часов",
				$time - $claims["nbf"],
			]);
		}*/

		if(isset($claims["nbf"]) and (floor(($time - $claims["nbf"]) / 60 / 60) > 40 or $claims["nbf"] === 0)){
			//throw new VerifyLoginException("Token has expired.");
		}

 		if(isset($claims["exp"]) and $claims["exp"] < $time - self::CLOCK_DRIFT_MAX){
 			throw new VerifyLoginException("Token has expired - check the server's date/time matches the client.");
 		}


		/*if(isset($claims["exp"])){
			print_r([
				"exp",
				floor(($claims["exp"] - $time)/60/60/24) . " дней",
				$claims["exp"] - $time
			]);
		}*/
		if(isset($claims["exp"]) and !in_array(floor(($claims["exp"] - $time) / 60 / 60 / 24), [362, 363, 364, 365])){
			//var_dump(floor(($claims["exp"] - $time) / 60 / 60 / 24));
			//throw new VerifyLoginException("Token can't be used yet.");
		}

 		$currentPublicKey = $claims["identityPublicKey"] ?? null; //if there are further links, the next link should be signed with this
 	}

	public function onCompletion(Server $server){
		$callback = $this->fetchLocal();
		$callback($this->clientPublicKey, $this->error, $this->authenticated);
	}
}
