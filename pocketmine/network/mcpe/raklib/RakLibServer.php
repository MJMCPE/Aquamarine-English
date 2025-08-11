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

namespace pocketmine\network\mcpe\raklib;

use pocketmine\snooze\SleeperNotifier;
use pocketmine\thread\Thread;
use pocketmine\thread\NonThreadSafeValue;
use ThreadedLogger;
use raklib\server\ServerSocket;
use raklib\generic\SocketException;
use raklib\server\ipc\RakLibToUserThreadMessageSender;
use raklib\server\ipc\UserToRakLibThreadMessageReceiver;
use raklib\server\Server;
use raklib\server\SimpleProtocolAcceptor;
use raklib\utils\ExceptionTraceCleaner;
use raklib\utils\InternetAddress;
use pmmp\thread\Thread as NativeThread;
use pmmp\thread\ThreadSafeArray;
use function error_get_last;
use function gc_enable;
use function ini_set;
use function register_shutdown_function;

class RakLibServer extends Thread{
	private NonThreadSafeValue $address;

	/** @var bool */
	protected bool $cleanShutdown = false;
	/** @var bool */
	protected bool $ready = false;

	public float $averageTPS = 0;

	/** @var string */
	private string $mainPath;

	private ThreadedLogger $logger;
	private ThreadSafeArray $mainToThreadBuffer;
	private ThreadSafeArray $threadToMainBuffer;

	private int $serverId = 0;
	private int $maxMtuSize;
	private int $protocolVersion = 8;
	private SleeperNotifier $sleeperNotifier;

	public function __construct(ThreadedLogger $logger, ThreadSafeArray $mainToThreadBuffer, ThreadSafeArray $threadToMainBuffer, InternetAddress $address, int $maxMtuSize, SleeperNotifier $sleeperNotifier){
		$this->logger = $logger;
		$this->mainToThreadBuffer = $mainToThreadBuffer;
		$this->threadToMainBuffer = $threadToMainBuffer;
		$this->sleeperNotifier = $sleeperNotifier;

		$this->serverId = mt_rand(0, PHP_INT_MAX);
		$this->maxMtuSize = $maxMtuSize;
		$this->address = new NonThreadSafeValue($address);

		if(\Phar::running(true) !== ""){
			$this->mainPath = \Phar::running(true);
		}else{
			if(($cwd = getcwd()) === false or ($realCwd = realpath($cwd)) === false){
				throw new \RuntimeException("Failed to get current working directory");
			}
			$this->mainPath = $realCwd . DIRECTORY_SEPARATOR;
		}
	}

	public function getTicksPerSecondAverage(): float{
		return $this->averageTPS;
	}

	/**
	 * @return void
	 */
	 public function shutdownHandler(): void{
 		if($this->cleanShutdown !== true){
 			$error = error_get_last();
 			if($error !== null){
 				$this->logger->emergency("Fatal error: " . $error["message"] . " in " . $error["file"] . " on line " . $error["line"]);
 			}else{
 				$this->logger->emergency("RakLib shutdown unexpectedly");
 			}
 		}
 	}

	public function startAndWait(int $options = NativeThread::INHERIT_CONSTANTS): void{
		$this->start($options);
		$this->synchronized(function() : void{
			while(!$this->ready){
				$this->wait();
			}
		});
	}

	public function onRun(): void{
		try{
			@cli_set_process_title(\pocketmine\NAME . " " .\pocketmine\VERSION . " {$this->getThreadName()}");
			gc_enable();
			ini_set("display_errors", '1');
			ini_set("display_startup_errors", '1');

			register_shutdown_function([$this, "shutdownHandler"]);

			$socket = new ServerSocket($this->address->deserialize());

			$manager = new Server(
				$this->serverId,
				$this->logger,
				$socket,
				$this->maxMtuSize,
				new SimpleProtocolAcceptor($this->protocolVersion),
				new UserToRakLibThreadMessageReceiver(new PthreadsChannelReader($this->mainToThreadBuffer)),
				new RakLibToUserThreadMessageSender(new SnoozeAwarePthreadsChannelWriter($this->threadToMainBuffer, $this->sleeperNotifier)),
				new ExceptionTraceCleaner($this->mainPath),
				$this
			);
			$this->synchronized(function() : void{
				$this->ready = true;
				$this->notify();
			});
			while(!$this->isKilled){
				$manager->tickProcessor();
			}
			$manager->waitShutdown();
			$this->cleanShutdown = true;
		}catch(\Throwable $e){
			$this->logger->logException($e);
		}
	}

	public function getServerId(): int{
		return $this->serverId;
	}

	public function getThreadName() : string{
		return "RakLib";
	}
}
