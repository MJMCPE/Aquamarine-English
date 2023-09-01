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

 /*
 	*
	* NOT YET COMPLETE!
	*
	*/

namespace pocketmine\scheduler;

use pocketmine\Server;
use pocketmine\utils\MainLogger;
use pocketmine\thread\{ThreadSafeClosure, Worker};
use pmmp\thread\{ThreadSafeArray, Thread, Runnable};
use function igbinary_serialize;
use function igbinary_unserialize;
use SplObjectStorage;
use Closure;

class AsyncClosureTask extends Runnable{

	private static ?SplObjectStorage $localObjectStorage = null;

	public ThreadSafeArray $safeThreadClosure;
	//public Closure $onCompletionClosure;

	private $result = null;
	private bool $serialized = false;
	private bool $cancelRun = false;
	private ?int $taskId = null;
	private bool $crashed = false;
	private bool $isGarbage = false;
	private bool $isFinished = false;

	public function __construct(Closure $asyncClosure, Closure $onCompletionClosure = null){
		$asyncClosure = Closure::bind($asyncClosure, $this);
		$this->safeThreadClosure = new ThreadSafeArray;
		$this->safeThreadClosure[] = $asyncClosure;
		if($onCompletionClosure !== null){
			$onCompletionClosure = Closure::bind($onCompletionClosure, $this);
			$this->storeLocal($onCompletionClosure);
		}
	}

	public function isGarbage(): bool{
		return $this->isGarbage;
	}

	public function setGarbage(){
		$this->isGarbage = true;
	}

	public function getCurrentWorker(): ?Worker{
		if(($worker = Thread::getCurrentThread()) instanceof Worker){
			return $worker;
		}
		return null;
	}

	public function isFinished(): bool{
		return $this->isFinished;
	}

	public function run(): void{
		$this->result = null;
		$this->isGarbage = false;

		if($this->cancelRun !== true){
			try{
				$closure = $this->safeThreadClosure->shift();
				($closure)();
				//$this->safeThreadClosure->execute();
			}catch(\Throwable $e){
				$this->crashed = true;
				$this->getCurrentWorker()->handleException($e);
			}
		}

		$this->isFinished = true;
		$this->setGarbage();
	}

	public function isCrashed(): bool{
		return $this->crashed or $this->isTerminated();
	}

	public function getResult(){
		return $this->serialized ? igbinary_unserialize($this->result) : $this->result;
	}

	public function cancelRun(): void{
		$this->cancelRun = true;
	}

	public function hasCancelledRun(): bool{
		return $this->cancelRun === true;
	}

	public function hasResult(): bool{
		return $this->result !== null;
	}

  public function setResult($result){
    $this->result = ($this->serialized = !is_scalar($result)) ? igbinary_serialize($result) : $result;
	}

	public function setTaskId(int $taskId){
		$this->taskId = $taskId;
	}

	public function getTaskId(): int{
		return $this->taskId;
	}

	public function getFromThreadStore($identifier){
		if($this->getCurrentWorker() === null or $this->isGarbage()){
			throw new \BadMethodCallException("Objects stored in AsyncWorker thread-local storage can only be retrieved during task execution");
		}
		return $this->getCurrentWorker()->getFromThreadStore($identifier);
	}

	public function saveToThreadStore($identifier, $value){
		if($this->getCurrentWorker() === null or $this->isGarbage()){
			throw new \BadMethodCallException("Objects can only be added to AsyncWorker thread-local storage during task execution");
		}
		$this->getCurrentWorker()->saveToThreadStore($identifier, $value);
	}

	public function removeFromThreadStore(string $identifier) : void{
		if($this->getCurrentWorker() === null or $this->isGarbage()){
			throw new \BadMethodCallException("Objects can only be removed from AsyncWorker thread-local storage during task execution");
		}
		$this->getCurrentWorker()->removeFromThreadStore($identifier);
	}

	public function onCompletion(Server $server): void{
		$closure = $this->fetchLocal();
		if($closure === null){
			return;
		}
		($closure)($server);
	}

	protected function storeLocal($complexData){
		if($this->getCurrentWorker() !== null and $this->getCurrentWorker() === Thread::getCurrentThread()){
			throw new \BadMethodCallException("Objects can only be stored from the parent thread");
		}

		if(self::$localObjectStorage === null){
			self::$localObjectStorage = new \SplObjectStorage(); //lazy init
		}

		if(isset(self::$localObjectStorage[$this])){
			throw new \InvalidStateException("Already storing complex data for this async task");
		}
		self::$localObjectStorage[$this] = $complexData;
	}

	protected function fetchLocal(){
		try{
			return $this->peekLocal();
		}finally{
			if(self::$localObjectStorage !== null){
				unset(self::$localObjectStorage[$this]);
			}
		}
	}

	protected function peekLocal(){
		if(self::$localObjectStorage === null or !isset(self::$localObjectStorage[$this])){
			return null;
		}

		return self::$localObjectStorage[$this];
	}

	public function removeDanglingStoredObjects(): bool{
		if(self::$localObjectStorage !== null and isset(self::$localObjectStorage[$this])){
			unset(self::$localObjectStorage[$this]);
			return true;
		}

		return false;
	}
}
