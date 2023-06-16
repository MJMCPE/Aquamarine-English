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
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\level;

use pocketmine\Thread;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\FullChunkDataPacket;
use Threaded;
use ClassLoader;

class PacketMaker extends Thread{

	protected $classLoader;
	protected bool $running = true;

	protected Threaded $externalQueue;
	protected Threaded $internalQueue;

	public function __construct(ClassLoader $loader = null){
		$this->externalQueue = new Threaded;
		$this->internalQueue = new Threaded;
		$this->classLoader = $loader;
		$this->start();
	}

	public function run(){
		$this->registerClassLoader();
		gc_enable();
		ini_set("memory_limit", -1);
		ini_set("display_errors", 1);
    ini_set("display_startup_errors", 1);
    set_error_handler([$this, "errorHandler"], E_ALL);
		@cli_set_process_title("Aquamarine PacketMaker");
		$this->tickProcessor();
	}

	public function pushMainToThreadPacket(string $data){
		$this->internalQueue[] = $data;
	}

	public function pushThreadToMainPacket(string $data){
		$this->externalQueue[] = $data;
	}

	public function readMainToThreadPacket(): ?string{
		return $this->internalQueue->shift();
	}
	public function readThreadToMainPacket(): ?string{
		return $this->externalQueue->shift();
	}

	protected function tickProcessor(){
		while($this->running){
			$start = microtime(true);
			$this->tick();
			$time = microtime(true) - $start;
			if($time < 0.05){
				time_sleep_until(microtime(true) + (0.05 - $time));
			}
		}
	}

	protected function tick(){
		while(($data = $this->readMainToThreadPacket()) !== null){
			$this->encodePacket(unserialize($data));
		}
	}

	protected function encodePacket(PacketMakerEntry $entry){
		if($entry->encodeChunk){
			foreach($entry->chunks as $data){
				$batch = new BatchPacket();
				$pk = new FullChunkDataPacket();
				$pk->chunkX = $data[0];
				$pk->chunkZ = $data[1];
				$pk->data = $data[2];
				$batch->addPacket($pk);
				$batch->setCompressionLevel(-1); //TODO
				$batch->encode();
				$ready[] = [$data[0], $data[1], $batch->buffer];
			}
			$result = new PacketMakerEntry(null, null, true, $ready, $entry->levelId);
			$this->pushThreadToMainPacket(serialize($result));
		}else{
			if(!$entry->packet->isEncoded){
				$entry->packet->encode();
				$entry->packet->isEncoded = true;
				$result = new PacketMakerEntry($entry->packet, $entry->targets);
				$this->pushThreadToMainPacket(serialize($result));
			}
		}
	}

	public function errorHandler($errno, $errstr, $errfile, $errline, $context, $trace = null){
		$errorConversion = [
			E_ERROR => "E_ERROR",
			E_WARNING => "E_WARNING",
			E_PARSE => "E_PARSE",
			E_NOTICE => "E_NOTICE",
			E_CORE_ERROR => "E_CORE_ERROR",
			E_CORE_WARNING => "E_CORE_WARNING",
			E_COMPILE_ERROR => "E_COMPILE_ERROR",
			E_COMPILE_WARNING => "E_COMPILE_WARNING",
			E_USER_ERROR => "E_USER_ERROR",
			E_USER_WARNING => "E_USER_WARNING",
			E_USER_NOTICE => "E_USER_NOTICE",
			E_STRICT => "E_STRICT",
			E_RECOVERABLE_ERROR => "E_RECOVERABLE_ERROR",
			E_DEPRECATED => "E_DEPRECATED",
			E_USER_DEPRECATED => "E_USER_DEPRECATED",
		];
		$errno = isset($errorConversion[$errno]) ? $errorConversion[$errno] : $errno;
		if(($pos = strpos($errstr, "\n")) !== false){
			$errstr = substr($errstr, 0, $pos);
		}

		echo "An $errno error happened: \"$errstr\" in \"$errfile\" at line $errline\n";

		foreach(($trace = $this->getTrace($trace === null ? 3 : 0, $trace)) as $i => $line){
			echo $line."\n";
		}

		return true;
	}

	public function getTrace($start = 1, $trace = null){
		if($trace === null){
			if(function_exists("xdebug_get_function_stack")){
				$trace = array_reverse(xdebug_get_function_stack());
			}else{
				$e = new \Exception();
				$trace = $e->getTrace();
			}
		}

		$messages = [];
		$j = 0;
		for($i = (int) $start; isset($trace[$i]); ++$i, ++$j){
			$params = "";
			if(isset($trace[$i]["args"]) or isset($trace[$i]["params"])){
				if(isset($trace[$i]["args"])){
					$args = $trace[$i]["args"];
				}else{
					$args = $trace[$i]["params"];
				}
				foreach($args as $name => $value){
					$params .= (is_object($value) ? get_class($value) . " " . (method_exists($value, "__toString") ? $value->__toString() : "object") : gettype($value) . " " . @strval($value)) . ", ";
				}
			}
			$messages[] = "#$j " . (isset($trace[$i]["file"]) ? ($trace[$i]["file"]) : "") . "(" . (isset($trace[$i]["line"]) ? $trace[$i]["line"] : "") . "): " . (isset($trace[$i]["class"]) ? $trace[$i]["class"] . (($trace[$i]["type"] === "dynamic" or $trace[$i]["type"] === "->") ? "->" : "::") : "") . $trace[$i]["function"] . "(" . substr($params, 0, -2) . ")";
		}

		return $messages;
	}

	public function quit(): void{
		$this->synchronized(function() : void{
			$this->running = false;
			$this->notify();
		});
		parent::quit();
	}

	public function getThreadName(): string{
		return "PacketMaker Thread";
	}
}
