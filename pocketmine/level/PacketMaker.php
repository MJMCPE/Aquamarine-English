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
use pocketmine\snooze\SleeperNotifier;
use pocketmine\network\mcpe\protocol\BatchPacket;
use pocketmine\network\mcpe\protocol\FullChunkDataPacket;
use Threaded;
use ClassLoader;
use stdClass;
use ThreadedLogger;

class PacketMaker extends Thread{

	public const ENCODE_PACKET = 0;
	public const CHUNK_PACKET = 1;

	private const PACKET_MAKER_TPS = 100;
	private const PACKET_MAKER_TIME_PER_TICK = 1 / self::PACKET_MAKER_TPS;

	protected $classLoader;
	protected bool $running = true;

	protected Threaded $externalQueue;
	protected Threaded $internalQueue;

	protected ThreadedLogger $logger;

	protected SleeperNotifier $mainThreadNotifier;

	public function __construct(ClassLoader $loader, SleeperNotifier $sleeper, ThreadedLogger $logger){
		$this->externalQueue = new Threaded;
		$this->internalQueue = new Threaded;
		$this->logger = $logger;
		$this->classLoader = $loader;
		$this->mainThreadNotifier = $sleeper;
	}

	public function run(){
		$this->registerClassLoader();
		gc_enable();
		ini_set("memory_limit", -1);
		ini_set("display_errors", 1);
    ini_set("display_startup_errors", 1);
    set_error_handler([$this, "errorHandler"], E_ALL);
		register_shutdown_function([$this, "shutdownHandler"]);
		@cli_set_process_title("Aquamarine PacketMaker");
		$this->tickProcessor();
	}

	public function shutdownHandler(){
		if($this->running){
			$error = error_get_last();
			if($error !== null){
				$this->logger->emergency("Fatal error: " . $error["message"] . " in " . $error["file"] . " on line " . $error["line"]);
			}else{
				$this->logger->emergency("PacketMakerThread shutdown unexpectedly");
			}
		}
	}

	public function getLogger(): ThreadedLogger{
		return $this->logger;
	}

	public function pushMainToThreadPacket(stdClass $data){
		$this->internalQueue[] = $data;
	}

	public function pushThreadToMainPacket(stdClass $data){
		$this->externalQueue[] = $data;
		$this->mainThreadNotifier->wakeupSleeper();
	}

	public function readMainToThreadPacket(): ?stdClass{
		return $this->internalQueue->shift();
	}

	public function readThreadToMainPacket(): ?stdClass{
		return $this->externalQueue->shift();
	}

	protected function tickProcessor(){
		while($this->running){
			$start = microtime(true);
			$this->tick();
			$time = microtime(true) - $start;
			if($time < self::PACKET_MAKER_TIME_PER_TICK){
				@time_sleep_until(microtime(true) + self::PACKET_MAKER_TIME_PER_TICK - $time);
			}
		}
	}

	protected function tick(){
		while(($packet = $this->readMainToThreadPacket()) !== null){
			if($packet->id === self::ENCODE_PACKET){
				$packet->packet->encode();
				$packet->packet->isEncoded = true;
				$this->pushThreadToMainPacket($packet);
			}elseif($packet->id === self::CHUNK_PACKET){
				foreach($packet->chunks as $chunk){
					$batch = new BatchPacket();
					$pk = new FullChunkDataPacket();
					$pk->chunkX = $chunk->x;
					$pk->chunkZ = $chunk->z;
					$pk->data = $chunk->data;
					$batch->addPacket($pk);
					$batch->setCompressionLevel(-1); //TODO
					$batch->encode();
					$result = new stdClass();
					$result->x = $chunk->x;
					$result->z = $chunk->z;
					$result->buffer = $batch->buffer;
					$ready[] = $result;
				}
				$encodedData = new stdClass();
				$encodedData->id = self::CHUNK_PACKET;
				$encodedData->levelId = $packet->levelId;
				$encodedData->chunks = $ready;
				$this->pushThreadToMainPacket($encodedData);
			}
		}
	}

	public function errorHandler($errno, $errstr, $errfile, $errline){
		if((error_reporting() & $errno) === 0){
			return false;
		}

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
			E_USER_DEPRECATED => "E_USER_DEPRECATED"
		];

		$errno = $errorConversion[$errno] ?? $errno;

		$errstr = preg_replace('/\s+/', ' ', trim($errstr));
		$errfile = $this->cleanPath($errfile);

		$this->getLogger()->debug("An $errno error happened: \"$errstr\" in \"$errfile\" at line $errline");

		foreach($this->getTrace(2) as $i => $line){
			$this->getLogger()->debug($line);
		}

		return true;
	}

	public function getTrace(int $start = 0, array $trace = null): array{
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
		for($i = $start; isset($trace[$i]); ++$i, ++$j){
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
			$messages[] = "#$j " . (isset($trace[$i]["file"]) ? $this->cleanPath($trace[$i]["file"]) : "") . "(" . (isset($trace[$i]["line"]) ? $trace[$i]["line"] : "") . "): " . (isset($trace[$i]["class"]) ? $trace[$i]["class"] . (($trace[$i]["type"] === "dynamic" or $trace[$i]["type"] === "->") ? "->" : "::") : "") . $trace[$i]["function"] . "(" . substr($params, 0, -2) . ")";
		}

		return $messages;
	}

	public function cleanPath(string $path): string{
		return str_replace(["\\", ".php", "phar://", str_replace(["\\", "phar://"], ["/", ""], $this->mainPath)], ["/", "", "", ""], $path);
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
