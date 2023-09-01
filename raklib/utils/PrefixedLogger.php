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

namespace raklib\utils;

use ThreadedLogger;

class PrefixedLogger{

	private ThreadedLogger $logger;
	private string $prefix;

	public function __construct(ThreadedLogger $logger, string $prefix){
		$this->logger = $logger;
		$this->prefix = "[" . $prefix . "] ";
	}

	public function emergency(string $message): void{
		$this->logger->emergency($this->prefix . $message);
	}

	public function alert(string $message): void{
		$this->logger->alert($this->prefix . $message);
	}

	public function critical(string $message): void{
		$this->logger->critical($this->prefix . $message);
	}

	public function error(string $message): void{
		$this->logger->error($this->prefix . $message);
	}

	public function warning(string $message): void{
		$this->logger->warning($this->prefix . $message);
	}

	public function notice(string $message): void{
		$this->logger->notice($this->prefix . $message);
	}

	public function info(string $message): void{
		$this->logger->info($this->prefix . $message);
	}

	public function debug(string $message): void{
		$this->logger->debug($this->prefix . $message);
	}
}
