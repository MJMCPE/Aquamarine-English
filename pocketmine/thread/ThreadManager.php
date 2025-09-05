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

use pmmp\thread\ThreadSafe;
use pmmp\thread\ThreadSafeArray;
use pocketmine\event\server\ServerThrowErrorEvent;
use pocketmine\Server;
use pocketmine\utils\MainLogger;
use function spl_object_id;

class ThreadManager extends ThreadSafe{

	private static ?self $instance = null;

	/**
	* @phpstan-var ThreadSafeArray<int, Thread|Worker>
	*/
	private ThreadSafeArray $threads;
	private ThreadSafeArray $threadsErrors;

	private function __construct(){
		$this->threads = new ThreadSafeArray();
		$this->threadsErrors = new ThreadSafeArray();
	}

	public static function init() : void{
		self::$instance = new ThreadManager();
	}

	public static function getInstance() : ThreadManager{
		if(self::$instance === null){
			self::$instance = new ThreadManager();
		}
		return self::$instance;
	}

	/**
	 * @param Worker|Thread $thread
	 */
	public function add(Worker|Thread $thread) : void{
		$this->threads[spl_object_id($thread)] = $thread;
	}

	/**
	 * @param Worker|Thread $thread
	 */
	public function remove(Worker|Thread $thread) : void{
		unset($this->threads[spl_object_id($thread)]);
	}

	/**
	 * @return Worker[]|Thread[]
	 */
	public function getAll() : array{
		$array = [];
		/**
		 * @var Worker|Thread $thread
		 */
		foreach($this->threads as $key => $thread){
			$array[$key] = $thread;
		}

		return $array;
	}

	public function stopAll() : int{
		$logger = MainLogger::getLogger();

		$erroredThreads = 0;

		foreach($this->getAll() as $thread){
			$logger->debug("Stopping " . $thread->getThreadName() . " thread");
			try{
				$thread->quit();
				$logger->debug($thread->getThreadName() . " thread stopped successfully.");
			}catch(ThreadException $e){
				++$erroredThreads;
				$logger->debug("Could not stop " . $thread->getThreadName() . " thread: " . $e->getMessage());
			}
		}

		return $erroredThreads;
	}

	public function threadThrowError(Worker|Thread $thread, string $exceptionMessage) : void{
		$this->threadsErrors[] = igbinary_serialize([$thread->getThreadName(), $exceptionMessage]);
	}

	public function processThreadErrors(): void{
		while(($data = $this->threadsErrors->shift()) !== null){
			[$threadName, $exceptionMessage] = igbinary_unserialize($data);
			Server::getInstance()->getPluginManager()->callEvent(new ServerThrowErrorEvent($threadName, $exceptionMessage));
		}
	}
}
