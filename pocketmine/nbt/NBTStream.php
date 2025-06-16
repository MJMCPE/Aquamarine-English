<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

declare(strict_types=1);

namespace pocketmine\nbt;

use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntArrayTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\NamedTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\nbt\tag\Tag;
#ifndef COMPILE
use pocketmine\utils\Binary;
#endif

#include <rules/NBT.h>

/**
 * Base Named Binary Tag encoder/decoder
 */
abstract class NBTStream extends NBT{

	public $buffer = "";
	public $offset = 0;

	public function get($len) {
		if($len < 0){
			$this->offset = strlen($this->buffer) - 1;
			return "";
		}elseif($len === true){
			return substr($this->buffer, $this->offset);
		}

		return $len === 1 ? $this->buffer[$this->offset++] : substr($this->buffer, ($this->offset += $len) - $len, $len);
	}

	public function put( $v) {
		$this->buffer .= $v;
	}

	public function feof() {
		return !isset($this->buffer[$this->offset]);
	}

	/**
	 * Decodes NBT from the given binary string and returns it.
	 *
	 * @param string $buffer
	 * @param bool	 $doMultiple Whether to keep reading after the first tag if there are more bytes in the buffer
	 *
	 * @return NamedTag|NamedTag[]
	 */
	public function read($buffer, $doMultiple = false, bool $network = false){
		$this->offset = 0;
		$this->buffer = $buffer;
		$data = $this->readTag();

		if($data === null){
			throw new \InvalidArgumentException("Found TAG_End at the start of buffer");
		}

		if($doMultiple and !$this->feof()){
			$data = [$data];
			do{
				$tag = $this->readTag();
				if($tag !== null){
					$data[] = $tag;
				}
			}while(!$this->feof());
		}
		$this->buffer = "";

		return $data;
	}

	/**
	 * Decodes NBT from the given compressed binary string and returns it. Anything decodable by zlib_decode() can be
	 * processed.
	 *
	 * @param string $buffer
	 *
	 * @return NamedTag|NamedTag[]
	 */
	public function readCompressed($buffer){
		return $this->read(zlib_decode($buffer));
	}

	/**
	 * @param NamedTag|NamedTag[] $data
	 *
	 * @return bool|string
	 */
	public function write(bool $network = false){
		$this->offset = 0;
		$this->buffer = "";

		if($data instanceof CompoundTag){
			$this->writeTag($data);

			return $this->buffer;
		}elseif(is_array($data)){
			foreach($data as $tag){
				$this->writeTag($tag);
			}
			return $this->buffer;
		}

		return false;
	}

	/**
	 * @param NamedTag|NamedTag[] $data
	 * @param int								 $compression
	 * @param int								 $level
	 *
	 * @return bool|string
	 */
	public function writeCompressed(int $compression = ZLIB_ENCODING_GZIP, $level = 7){
		if(($write = $this->write($data)) !== false){
			return match($compression){
				ZLIB_ENCODING_RAW => libdeflate_deflate_compress($write, $level),
				ZLIB_ENCODING_DEFLATE => libdeflate_zlib_compress($write, $level),
				ZLIB_ENCODING_GZIP => libdeflate_gzip_compress($write, $level)
			};
		}

		return false;
	}

	public function readTag(bool $network = false) {
		if($this->feof()){
			return null;
		}

		$tagType = $this->getByte();
		if($tagType === NBT::TAG_End){
			return null;
		}

		$tag = NBT::createTag($tagType);
		$tag->setName($this->getString());
		$tag->read($this);

		return $tag;
	}

	public function writeTag(Tag $tag, bool $network = false){
		$this->putByte($tag->getType());
		$this->putString($tag->getName());
		$tag->write($this);
	}

	public function writeEnd() : void{
		$this->putByte(NBT::TAG_End);
	}

	public function getByte(){
		return Binary::readByte($this->get(1));
	}

	public function getSignedByte(){
		return Binary::readSignedByte($this->get(1));
	}

	public function putByte( $v) {
		$this->buffer .= Binary::writeByte($v);
	}

	public function getString(bool $network = false){
		return $this->get($this->getShort());
	}

	/**
	 * @param string $v
	 * @throws \InvalidArgumentException if the string is too long
	 */
	public function putString($v, bool $network = false){
		$len = strlen($v);
		if($len > 32767){
			throw new \InvalidArgumentException("NBT strings cannot be longer than 32767 bytes, got $len bytes");
		}
		$this->putShort($len);
		$this->put($v);
	}

}
