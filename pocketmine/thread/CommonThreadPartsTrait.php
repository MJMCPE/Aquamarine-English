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

declare(strict_types=1);

namespace pocketmine\thread;

use pocketmine\Server;
use pocketmine\utils\Utils;
use ThreadSafeClassLoader;
use function error_reporting;

trait CommonThreadPartsTrait{
	private ?ThreadSafeClassLoader $classLoader = null;

	/** @var bool */
	protected $isKilled = false;

	/**
	 * @return ThreadSafeClassLoader
	 */
	public function getClassLoader() : ?ThreadSafeClassLoader{
		return $this->classLoader;
	}

	/**
	 * @param ThreadSafeClassLoader $loader
	*/
	public function setClassLoader(ThreadSafeClassLoader $loader = null){
		if($loader === null){
			$loader = Server::getInstance()->getLoader();
		}
		$this->classLoader = $loader;
	}

	/**
	 * Registers the class loaders for this thread.
	 *
	 * WARNING: This method MUST be called from any descendent threads' run() method to make autoloading usable.
	 * If you do not do this, you will not be able to use new classes that were not loaded when the thread was started
	 * (unless you are using a custom autoloader).
	 */

	public function registerClassLoader() : void{
		if($this->classLoader !== null){
			$this->classLoader->register(true);
		}
	}

	final public function run() : void{
		echo "[" . date("H:i:s") . "] {$this->getThreadName()} started" . PHP_EOL;
		//var_dump(cli_get_process_title());
		//cli_set_process_title(\pocketmine\NAME . " " .\pocketmine\VERSION . " {$this->getThreadName()}");
		error_reporting(-1);
		$this->registerClassLoader();
		set_error_handler([Utils::class, 'errorExceptionHandler']);
		$this->onRun();
		echo "[" . date("H:i:s") . "] {$this->getThreadName()} stopped" . PHP_EOL;
				//var_dump(cli_get_process_title());
	}

	/**
	 * Runs code on the thread.
	 */
	abstract protected function onRun() : void;

	public function getThreadName() : string{
		return (new \ReflectionClass($this))->getShortName();
	}
}
