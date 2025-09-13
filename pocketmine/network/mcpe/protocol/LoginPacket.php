<?php

/*
 *
 *  _____            _               _____
 * / ____|          (_)             |  __ \
 *| |  __  ___ _ __  _ ___ _   _ ___| |__) | __ ___
 *| | |_ |/ _ \ '_ \| / __| | | / __|  ___/ '__/ _ \
 *| |__| |  __/ | | | \__ \ |_| \__ \ |   | | | (_) |
 * \_____|\___|_| |_|_|___/\__, |___/_|   |_|  \___/
 *                         __/ |
 *                        |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author GenisysPro
 * @link https://github.com/GenisysPro/GenisysPro
 *
 *
*/

namespace pocketmine\network\mcpe\protocol;

use pocketmine\utils\BinaryStream;
use pocketmine\utils\Utils;

class LoginPacket extends DataPacket {
	public const int NETWORK_ID = ProtocolInfo::LOGIN_PACKET;

	const EDITION_POCKET = 0;

	public $username;
	public $protocol;
	public $gameEdition;
	public $clientUUID;
	public $clientId;
	public $identityPublicKey;
	public $serverAddress;

	public $skinId = null;
	public $skin = null;

	public $clientData = [];
	public $chainData;
	public $clientDataJwt;

	public $deviceModel;
	public $deviceOS;

	public $languageCode;
	public $guiScale;
	public $tenantId;
	public $gameVersion;
	public $ADRole;
	public $exp;
	public $nbf;
	public $currentInputMode;
	public $defaultInputMode;
	public $uiProfile;

	public function canBeSentBeforeLogin() : bool{
		return true;
	}

	public function mayHaveUnreadBytes() : bool{
		return $this->protocol !== ProtocolInfo::CURRENT_PROTOCOL;
	}

	public function decode(): void{
		$this->protocol = $this->getInt();
		if(in_array($this->protocol, ProtocolInfo::ACCEPTED_PROTOCOLS)){
			$this->gameEdition = $this->getByte();
			$this->decodeConnectionRequest();
		}else{
			$this->buffer = "";
		}
	}

	protected function decodeConnectionRequest() : void{
		$buffer = new BinaryStream($this->getString());

		$this->chainData = json_decode($buffer->get($buffer->getLInt()), true);
		$hasExtraData = false;
		foreach($this->chainData["chain"] as $chain){
			$webtoken = Utils::decodeJWT($chain);
			if(isset($webtoken["extraData"])){
				if($hasExtraData){
					throw new \RuntimeException("Found 'extraData' multiple times in key chain");
				}
				$hasExtraData = true;
				if(isset($webtoken["extraData"]["displayName"])){
					$this->username = $webtoken["extraData"]["displayName"];
				}
				if(isset($webtoken["extraData"]["identity"])){
					$this->clientUUID = $webtoken["extraData"]["identity"];
				}
			}

			if(isset($webtoken["exp"])){
				$this->exp = $webtoken["exp"];
			}
			if(isset($webtoken["nbf"])){
				$this->nbf = $webtoken["nbf"];
			}
			if(isset($webtoken["identityPublicKey"])){
				$this->identityPublicKey = $webtoken["identityPublicKey"];
			}
		}

		$this->clientDataJwt = $buffer->get($buffer->getLInt());
		$this->clientData = Utils::decodeJWT($this->clientDataJwt);

		$this->clientData["GameEdition"] = $this->gameEdition;

		$this->clientId = $this->clientData["ClientRandomId"] ?? 0;
		$this->serverAddress = $this->clientData["ServerAddress"] ?? "";

		$this->skinId = $this->clientData["SkinId"] ?? null;

		if(isset($this->clientData["SkinData"])){
			$this->skin = base64_decode($this->clientData["SkinData"]);
		}

		if(isset($this->clientData["LanguageCode"])){
			$this->languageCode = $this->clientData["LanguageCode"];
		}
		if(isset($this->clientData["DeviceModel"])){
			$this->deviceModel = $this->clientData["DeviceModel"];
		}
		if(isset($this->clientData["DeviceOS"])){
			$this->deviceOS = $this->clientData["DeviceOS"];
		}
		if(isset($this->clientData["CurrentInputMode"])){
			$this->currentInputMode = $this->clientData["CurrentInputMode"];
		}
		if(isset($this->clientData["DefaultInputMode"])){
			$this->defaultInputMode = $this->clientData["DefaultInputMode"];
		}
		if(isset($this->clientData["UIProfile"])){
			$this->uiProfile = $this->clientData["UIProfile"];
		}
		if(isset($this->clientData["GuiScale"])){
			$this->guiScale = $this->clientData["GuiScale"];
		}
		if(isset($this->clientData["TenantId"])){
			$this->tenantId = $this->clientData["TenantId"];
		}
		if(isset($this->clientData["GameVersion"])){
			$this->gameVersion = $this->clientData["GameVersion"];
		}
		if(isset($this->clientData["ADRole"])){
			$this->ADRole = $this->clientData["ADRole"];
		}
 	}

	/**
	 *
	 */
	public function encode(): void{

	}

	/**
	 * @param $token
	 * @param $key
	 *
	 * @return array
	 */
	public function decodeToken($token, $key){
		$tokens = explode(".", $token);
		list($headB64, $payloadB64, $sigB64) = $tokens;

		if($key !== null and extension_loaded("openssl")){
			$sig = base64_decode(strtr($sigB64, '-_', '+/'), true);
			$rawLen = 48; // ES384
			for($i = $rawLen; $i > 0 and $sig[$rawLen - $i] == chr(0); $i--){
			}
			$j = $i + (ord($sig[$rawLen - $i]) >= 128 ? 1 : 0);
			for($k = $rawLen; $k > 0 and $sig[2 * $rawLen - $k] == chr(0); $k--){
			}
			$l = $k + (ord($sig[2 * $rawLen - $k]) >= 128 ? 1 : 0);
			$len = 2 + $j + 2 + $l;
			$derSig = chr(48);
			if($len > 255){
				throw new \RuntimeException("Invalid signature format");
			}elseif($len >= 128){
				$derSig .= chr(81);
			}
			$derSig .= chr($len) . chr(2) . chr($j);
			$derSig .= str_repeat(chr(0), $j - $i) . substr($sig, $rawLen - $i, $i);
			$derSig .= chr(2) . chr($l);
			$derSig .= str_repeat(chr(0), $l - $k) . substr($sig, 2 * $rawLen - $k, $k);

			$verified = openssl_verify($headB64 . "." . $payloadB64, $derSig, "-----BEGIN PUBLIC KEY-----\n" . wordwrap($key, 64, "\n", true) . "\n-----END PUBLIC KEY-----\n", OPENSSL_ALGO_SHA384) === 1;
		}else{
			$verified = false;
		}

		return [$verified, json_decode(base64_decode($payloadB64), true)];
	}

}
