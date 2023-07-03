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

use pocketmine\level\Level;
use pocketmine\Thread;
use pocketmine\snooze\SleeperNotifier;
use Threaded;
use ClassLoader;
use ThreadedLogger;

class ChunkGenerationThread extends Thread{

	public bool $running = true;

	public int $seed;
	public int $levelId;
	public int $waterHeight;
	public int $worldHeight;
	public string $generatorClass;
	public string $settings;

	public $classLoader;
	public Threaded $externalQueue;
	public Threaded $internalQueue;
	public ThreadedLogger $logger;
	public SleeperNotifier $mainThreadNotifier;

	public function __construct(ClassLoader $loader, SleeperNotifier $sleeper, ThreadedLogger $logger, Level $level, string $generatorClass, array $generatorSettings = []){
		$this->externalQueue = new Threaded;
		$this->internalQueue = new Threaded;
		$this->logger = $logger;
		$this->classLoader = $loader;
		$this->mainThreadNotifier = $sleeper;
		$this->generatorClass = $generatorClass;
		$this->waterHeight = $level->getWaterHeight();
		$this->settings = serialize($generatorSettings);
		$this->seed = $level->getSeed();
		$this->worldHeight = $level->getWorldHeight();

		$this->start(PTHREADS_INHERIT_CONSTANTS);
	}

	public function run(){
		$this->registerClassLoader();
		gc_enable();
		ini_set("memory_limit", -1);
		ini_set("display_errors", 1);
    ini_set("display_startup_errors", 1);
    set_error_handler([$this, "errorHandler"], E_ALL);
		register_shutdown_function([$this, "shutdownHandler"]);
		@cli_set_process_title("Aquamarine ChunkGenerationThread");

		new ChunkGenerator($this, $this->seed, $this->waterHeight, $this->worldHeight, $this->settings, $this->generatorClass);
	}

	public function shutdownHandler(){
		if($this->running){
			$error = error_get_last();
			if($error !== null){
				$this->logger->emergency("Fatal error: " . $error["message"] . " in " . $error["file"] . " on line " . $error["line"]);
			}else{
				$this->logger->emergency("ChunkGenerationThread shutdown unexpectedly");
			}
		}
	}

	public function getLogger(): ThreadedLogger{
		return $this->logger;
	}

	public function pushMainToThread($data){
		$this->internalQueue[] = $data;
	}

	public function pushThreadToMain($data){
		$this->externalQueue[] = $data;
		$this->mainThreadNotifier->wakeupSleeper();
	}

	public function readMainToThread(){
		return $this->internalQueue->shift();
	}

	public function readThreadToMain(){
		return $this->externalQueue->shift();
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
		return "ChunkGeneration Thread";
	}
}
