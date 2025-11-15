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

namespace pocketmine\event;

use pocketmine\entity\Entity;
use pocketmine\network\mcpe\protocol\DataPacket;
use pocketmine\Player;
use pocketmine\scheduler\PluginTask;
use pocketmine\scheduler\TaskHandler;
use pocketmine\tile\Tile;
use function dechex;

abstract class Timings{
	private static bool $initialized = false;

	public static TimingsHandler $fullTickTimer;
	public static TimingsHandler $serverTickTimer;
	public static TimingsHandler $memoryManagerTimer;
	public static TimingsHandler $garbageCollectorTimer;
	public static TimingsHandler $titleTickTimer;
	public static TimingsHandler $serverRawPacketTimer;
	public static TimingsHandler $playerListTimer;
	public static TimingsHandler $playerNetworkTimer;
	public static TimingsHandler $playerNetworkEncodeTimer;
	public static TimingsHandler $playerNetworkReceiveTimer;
	public static TimingsHandler $playerNetworkDecodeTimer;
	public static TimingsHandler $playerChunkOrderTimer;
	public static TimingsHandler $playerChunkSendTimer;
	public static TimingsHandler $connectionTimer;
	public static TimingsHandler $tickablesTimer;
	public static TimingsHandler $schedulerTimer;
	public static TimingsHandler $chunkIOTickTimer;
	public static TimingsHandler $timeUpdateTimer;
	public static TimingsHandler $serverCommandTimer;
	public static TimingsHandler $worldLoadTimer;
	public static TimingsHandler $worldSaveTimer;
	public static TimingsHandler $generationTimer;
	public static TimingsHandler $populationTimer;
	public static TimingsHandler $generationCallbackTimer;
	public static TimingsHandler $permissibleCalculationTimer;
	public static TimingsHandler $permissionDefaultTimer;
	public static TimingsHandler $entityMoveTimer;
	public static TimingsHandler $playerCheckNearEntitiesTimer;
	public static TimingsHandler $tickEntityTimer;
	public static TimingsHandler $activatedEntityTimer;
	public static TimingsHandler $tickTileEntityTimer;
	public static TimingsHandler $timerEntityBaseTick;
	public static TimingsHandler $entityProccessMove;
	public static TimingsHandler $timerLivingEntityBaseTick;
	public static TimingsHandler $timerEntityAI;
	public static TimingsHandler $timerEntityAICollision;
	public static TimingsHandler $timerEntityAIMove;
	public static TimingsHandler $timerEntityTickRest;
	public static TimingsHandler $schedulerSyncTimer;
	public static TimingsHandler $schedulerAsyncTimer;
	public static TimingsHandler $playerCommandTimer;
	public static TimingsHandler $playerVisibilitySystem;
	public static TimingsHandler $craftingDataCacheRebuildTimer;
	public static array $entityTypeTimingMap = [];
	public static array $tileEntityTypeTimingMap = [];
	public static array $packetReceiveTimingMap = [];
	public static array $packetSendTimingMap = [];
	public static array $packetEncodeTimingMap = [];
	public static array $pluginTaskTimingMap = [];
	public static TimingsHandler $queryUpdate;
	public static TimingsHandler $connection;
	public static TimingsHandler $processLevelProvder;
	public static TimingsHandler $processChunkLoadResult;

	public static function init(){
		if(self::$initialized){
			return;
		}
		self::$initialized = true;

		self::$fullTickTimer = new TimingsHandler("Full Server Tick");
		self::$serverTickTimer = new TimingsHandler("** Full Server Tick", self::$fullTickTimer);
		self::$memoryManagerTimer = new TimingsHandler("Memory Manager");
		self::$garbageCollectorTimer = new TimingsHandler("Garbage Collector", self::$memoryManagerTimer);
		self::$titleTickTimer = new TimingsHandler("Console Title Tick");
		self::$serverRawPacketTimer = new TimingsHandler("Raw packets (Query)");
		self::$playerListTimer = new TimingsHandler("Player List");
		self::$playerNetworkTimer = new TimingsHandler("Player Network Send");
		self::$playerNetworkEncodeTimer = new TimingsHandler("Player Network Encode");
		self::$playerNetworkReceiveTimer = new TimingsHandler("Player Network Receive");
		self::$playerNetworkDecodeTimer = new TimingsHandler("Player Network Decode");
		self::$playerChunkOrderTimer = new TimingsHandler("Player Order Chunks");
		self::$playerChunkSendTimer = new TimingsHandler("Player Send Chunks");
		self::$connectionTimer = new TimingsHandler("Connection Handler");
		self::$tickablesTimer = new TimingsHandler("Tickables");
		self::$schedulerTimer = new TimingsHandler("Scheduler");
		self::$chunkIOTickTimer = new TimingsHandler("ChunkIOTick");
		self::$timeUpdateTimer = new TimingsHandler("Time Update");
		self::$serverCommandTimer = new TimingsHandler("Server Command");
		self::$worldLoadTimer = new TimingsHandler("World Load");
		self::$worldSaveTimer = new TimingsHandler("World Save");
		self::$generationTimer = new TimingsHandler("World Generation");
		self::$populationTimer = new TimingsHandler("World Population");
		self::$generationCallbackTimer = new TimingsHandler("World Generation Callback");
		self::$permissibleCalculationTimer = new TimingsHandler("Permissible Calculation");
		self::$permissionDefaultTimer = new TimingsHandler("Default Permission Calculation");

		self::$playerCheckNearEntitiesTimer = new TimingsHandler("** checkNearEntities");
		self::$tickEntityTimer = new TimingsHandler("** tickEntity");
		self::$entityMoveTimer = new TimingsHandler("** entityMove", self::$tickEntityTimer);
		self::$activatedEntityTimer = new TimingsHandler("** activatedTickEntity");
		self::$tickTileEntityTimer = new TimingsHandler("** tickTileEntity");

		self::$timerEntityBaseTick = new TimingsHandler("** entityBaseTick", self::$tickEntityTimer);
		self::$entityProccessMove = new TimingsHandler("** entityProccessMove", self::$tickEntityTimer);
		self::$queryUpdate = new TimingsHandler("** queryUpdate");
		self::$timerLivingEntityBaseTick = new TimingsHandler("** livingEntityBaseTick", self::$tickEntityTimer);
		self::$timerEntityAI = new TimingsHandler("** livingEntityAI", self::$entityMoveTimer);
		self::$timerEntityAICollision = new TimingsHandler("** livingEntityAICollision", self::$entityMoveTimer);
		self::$timerEntityAIMove = new TimingsHandler("** livingEntityAIMove", self::$entityMoveTimer);
		self::$timerEntityTickRest = new TimingsHandler("** livingEntityTickRest");

		self::$schedulerSyncTimer = new TimingsHandler("** Scheduler - Sync Tasks");
		self::$schedulerAsyncTimer = new TimingsHandler("** Scheduler - Async Tasks");

		self::$playerCommandTimer = new TimingsHandler("** playerCommand");
		self::$playerVisibilitySystem = new TimingsHandler("** playerVisibilitySystem");
		self::$craftingDataCacheRebuildTimer = new TimingsHandler("** craftingDataCacheRebuild");
		self::$connection = new TimingsHandler("** RakLibInterface");
		self::$processLevelProvder = new TimingsHandler("** processLevelProvder");
		self::$processChunkLoadResult = new TimingsHandler("** processChunkLoadResult");
	}

	/**
	 * @param TaskHandler $task
	 * @param						 $period
	 *
	 * @return TimingsHandler
	 */
	public static function getPluginTaskTimings(TaskHandler $task, $period): TimingsHandler{
		$ftask = $task->getTask();
		if($ftask instanceof PluginTask and $ftask->getOwner() !== null){
			$plugin = $ftask->getOwner()->getDescription()->getFullName();
		}elseif($task->timingName !== null){
			$plugin = "Scheduler";
		}else{
			$plugin = "Unknown";
		}

		$taskname = $task->getTaskName();

		$name = "Task: " . $plugin . " Runnable: " . $taskname;

		if($period > 0){
			$name .= "(interval:" . $period . ")";
		}else{
			$name .= "(Single)";
		}

		if(!isset(self::$pluginTaskTimingMap[$name])){
			self::$pluginTaskTimingMap[$name] = new TimingsHandler($name, self::$schedulerSyncTimer);
		}

		return self::$pluginTaskTimingMap[$name];
	}

	/**
	 * @param Entity $entity
	 *
	 * @return TimingsHandler
	 */
	public static function getEntityTimings(Entity $entity): TimingsHandler{
		$entityType = (new \ReflectionClass($entity))->getShortName();
		if(!isset(self::$entityTypeTimingMap[$entityType])){
			if($entity instanceof Player){
				self::$entityTypeTimingMap[$entityType] = new TimingsHandler("** tickEntity - EntityPlayer", self::$tickEntityTimer);
			}else{
				self::$entityTypeTimingMap[$entityType] = new TimingsHandler("** tickEntity - " . $entityType, self::$tickEntityTimer);
			}
		}

		return self::$entityTypeTimingMap[$entityType];
	}

	/**
	 * @param Tile $tile
	 *
	 * @return TimingsHandler
	 */
	public static function getTileEntityTimings(Tile $tile): TimingsHandler{
		$tileType = (new \ReflectionClass($tile))->getShortName();
		if(!isset(self::$tileEntityTypeTimingMap[$tileType])){
			self::$tileEntityTypeTimingMap[$tileType] = new TimingsHandler("** tickTileEntity - " . $tileType, self::$tickTileEntityTimer);
		}

		return self::$tileEntityTypeTimingMap[$tileType];
	}

	/**
	 * @param DataPacket $pk
	 *
	 * @return TimingsHandler
	 */
	public static function getReceiveDataPacketTimings(DataPacket $pk): TimingsHandler{
		if(!isset(self::$packetReceiveTimingMap[$pk::NETWORK_ID])){
			$pkName = (new \ReflectionClass($pk))->getShortName();
			self::$packetReceiveTimingMap[$pk::NETWORK_ID] = new TimingsHandler("** receivePacket - " . $pkName . " [0x" . dechex($pk::NETWORK_ID) . "]", self::$playerNetworkReceiveTimer);
		}

		return self::$packetReceiveTimingMap[$pk::NETWORK_ID];
	}


	/**
	 * @param DataPacket $pk
	 *
	 * @return TimingsHandler
	 */
	public static function getSendDataPacketTimings(DataPacket $pk): TimingsHandler{
		if(!isset(self::$packetSendTimingMap[$pk::NETWORK_ID])){
			$pkName = (new \ReflectionClass($pk))->getShortName();
			self::$packetSendTimingMap[$pk::NETWORK_ID] = new TimingsHandler("** sendPacket - " . $pkName . " [0x" . dechex($pk::NETWORK_ID) . "]", self::$playerNetworkTimer);
		}

		return self::$packetSendTimingMap[$pk::NETWORK_ID];
	}

	public static function getEncodeDataPacketTimings(DataPacket $pk): TimingsHandler{
		if(!isset(self::$packetEncodeTimingMap[$pk::NETWORK_ID])){
			$pkName = (new \ReflectionClass($pk))->getShortName();
			self::$packetEncodeTimingMap[$pk::NETWORK_ID] = new TimingsHandler("** encodePacket - " . $pkName . " [0x" . dechex($pk::NETWORK_ID) . "]", self::$playerNetworkEncodeTimer);
		}

		return self::$packetEncodeTimingMap[$pk::NETWORK_ID];
	}
}
