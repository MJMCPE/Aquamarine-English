___General information___
------
*1.1.4 release*:

  __Main__
  - Implemented a mostly-vanilla Ender Dragon (doesn't auto-spawn).
  - Vanilla Ender Crystals.
  - Implemented an entity update queue; entities can only update for a limited amount of time per tick — if there are a lot of them, only the entities themselves will lag, not the server.
  - Fully implemented multithreaded world provider.
  - Fully implemented minecarts with a chest and a hopper.
  - Full vanilla minecart and boat behavior.
  - Added vanilla creeper glow.
  - Proper SplashPotion implementation and fixes to potion effect durations.
  - Implemented the fishing rod.

  __Fixes__:
  - Fixed crafting recipes in the classic interface:
    - coal block
    - hay bale
    - lapis lazuli block
    - redstone block
    - emerald block
    - diamond block
    - iron block
    - gold block
  - Beds now keep their color after breaking.
  - Fixed the visual display of fake experience given through cheats.
  - Fixes to the enchanting table and anvil.
  - Fixed all known dupes.

  __API changes__:
  - There are too many changes and I'm too lazy to find and document them all.
  - Added the EndermanBlockTakeEvent and EndermanBlockPlaceEvent events for the enderman.
  - Added the WitherBlockBreakEvent event for the wither.
  - Added the HopperItemTakeEvent event for hoppers and hopper minecarts.

------

------
*1.1.3 release*:

  __Main__
  - The world provider was moved back to the main thread, due to a huge number of bugs and unexplained behavior.
  - Removed ChunkStorage.
  - Fixed some errors and bugs.
  - Fixed issues that prevented the core from starting with opcache and JIT.
  - Fixed boat behavior.
  - Entity movement processing was moved back to the main thread, due to inefficiency.
  - Added the ability to view RAM usage by file to the /status command.

------

------
*1.1.3 beta*:

  __Main__
  - Packet encoding and decoding moved to a separate thread.
  - World provider moved to a separate thread (chunks are saved and loaded asynchronously).
  - Removed all chunk loading/storage code from the Level class and moved it to a new ChunkStorage class.
  - Fixed some bugs.

------

------
*1.1.2 release*:

  __Main__
  - Implemented the purpur pillar.
  - Added a world generator with barriers (barrier generator).
  - Added the chest minecart and its basic functionality (can't be opened yet).
  - Improved falling blocks.
  - Added a limit on the number of blocks updated per second, which removes lag from large amounts of water/lava.
  - Added the AsyncClosureTask task.
  - Added automatic conversion of tiles and entities from worlds generated in the Java Edition.
  - Improved PvP knockback.
  - Implemented block breaking time, so the block cracking stage is now correct while mining.
  - Blocks you can bounce on are now implemented server-side as well.
  - Added the EntityBlockBounceEvent event.
  - Identical dropped items now stack into a single entity, which significantly reduces load in some cases.

  __Fixes__:
  - Fixed a bug related to splash potions.
  - Fixed a bug when creating golems.
  - Fixed a bug related to horses.
  - Lava damage seems to be fixed.

  __Additional__:
  - Removed a number of unused classes.

  __API changes__:
  - There are a lot of API changes every update and I'm too lazy to describe them all (sorry Nikita). But I'll describe how to work with AsyncClosureTask.
  > AsyncClosureTask extends the AsyncTask class

  >> Constructor arguments:<br/>
  >> Closure $closure, Closure $onCompletionClosure = null
  >> The $closure variable is an anonymous function that will run asynchronously. The $onCompletionClosure variable is an optional anonymous function that runs on the main thread after $closure finishes running asynchronously.

------
  Usage example:

```PHP
  //Get data from a file asynchronously
  $fileName = "myFile.txt";
  $task = new AsyncClosureTask(function() use ($fileName){ //create an anonymous function to run asynchronously
    $data = file_get_contents($fileName); //get the data from the file (this already happens asynchronously)
    $this->setResult($data); //$this is the AsyncClosureTask instance; set the result
  }, function(Server $server){ //this function runs on the main thread after the async function finishes
    $data = $this->getResult(); //get the result
    //you can now do whatever you need with this variable
  });
  Server::getInstance()->getScheduler()->scheduleAsyncTask($task);
```

------

------
*1.1.1 release*:

  __Main__
  - TNT and TNT minecarts can now be ignited by a bow enchanted with "Flame".
  - Improved the PvP system.
  - Mobs will start ticking when a player gets close to them, and will stop ticking when there are no players in render range (this gives a performance boost and removes some annoying issues).
  - Optimized falling blocks.

  __Fixes__:
  - Fixed various crashes and bugs.
  - Ice no longer melts in the Nether.
  - Totem effects are now vanilla.
  - Made arrows fully vanilla.
  - Some entity fixes.
  - The wither can no longer break bedrock.
  - Fixed cows.
  - Mobs in the Nether no longer spawn on the Nether roof.

  __Additional__:
  - Ghasts now drop loot.
  - Ghasts now spawn in the Nether.

------

------
*1.1.0 release*:

  __Main__
  - Core updated to PHP 8.2, minimum PHP version is now 8.2.
  - Core updated to RakLib 0.15.0.
  - Core updated to pmmpthread 6.X.X.

  - Implemented mobs: zombie pigman, slime, magma cube, ghast.
  - Implemented vanilla minecarts and boats.

  - Implemented a separate thread to handle all move-function calculations (movement processing).

  __Fixes__:
  - Fixed crashes and bugs from previous versions.

------

------
*1.0.9 release*:

  __Main__
  - Made vanilla Nether portals. The 1 block in the Nether = 8 blocks in the overworld system now works.
  - Made vanilla totem effects.
  - Optimized mobs, generation, and packet sending.
  - Optimized generation.
  - Optimized packet sending.
  - Improved packet filtering, added new DDoS protection.
  - Improved arrows.
  - Implemented a more-or-less vanilla wither (can break blocks).
  - Implemented vanilla chorus plants.
  - Encryption between client and server can now be disabled in pocketmine.yml (enable-encryption).
  - Removed the mobs config; all mob settings are now in the aquamarine.yml config, mobs section.

  __Fixes__:
  - Fixed bugs when teleporting between worlds and fixed a client PC crash when leaving the server.
  - Fixed a bug where the core version wasn't shown in query (it just showed "Aquamarine").
  - Fixed a bug where data flags weren't sent.
  - Fixed a bug where gained experience wasn't shown instantly; improved experience behavior.
  - The timings host is now read from pocketmine.yml (for unknown reasons, this wasn't done before).

  __API changes__:
  - EntityGenerateEvent is now called when a mob spawns in the world.
  - Added ServerShutdownEvent, called when the server shuts down.
  - Added PlayerUsePortalEvent, called when a player uses a portal.

  __Additional__:
  - Visual improvements to commands.
  - Each thread's name is now shown in htop (Linux only).
  - Added the PacketMaker thread.
  - Added the ChunkGeneration thread.
  - Packet encoding is now on a separate thread (PacketMaker).
  - Reduced CPU load during chunk loading; removed ChunkRequestTask, generation is now handled by the ChunkGeneration thread.

------

------
*1.0.8 release*:

  __Main__
  - Implemented encryption and JWT LoginPacket verification.
  - Implemented Redstone mechanics (partially).
  - Added observers to creative mode.
  - Fixed a bug with putting on armor via right-click (armor showed in the inventory after being worn).
  - Improved protection against broken clients.
  - Improved biome generation and selection.
  - Sped up core startup.
  - Fixed command messages.
  - Fixed various crashes/errors.
  - Items now stack properly.
  - The wither skeleton now works correctly.
  - Fixed a bug with light updates.
  - Massively improved optimization.
  - Blocks can no longer be placed inside themselves.
  - Reworked End world generation, now much closer to vanilla.
  - Improved anvil and enchanting table behavior.
------

------
*1.0.7 release*:

  [!!] Fixed a known dupe involving anvils and enchanting tables — vanilla anvils and enchanting tables now work without dupes!

  __Main__:
   - Minimum PHP version is now >= 7.4.
   - Fully implemented (almost) vanilla boats and minecarts.
   - Started adding type declarations to variables and functions in the main classes.
   - Made vanilla minecarts. They ride smoothly on rails and turn, even with a player in them.
   - FloatingTextParticle can now only be spawned in the correct world; improved the API for working with it.
   - Broad PHP 8.0 support.
   - Minor changes to mob knockback.
   - Changes to Location (removed unnecessary code).
   - Added the magma block to creative.
   - Changed boat and minecart mechanics.
   - Dynamite minecarts now explode on falling.

  __Fixes__:
   - Fixed some horse, minecart, and boat bugs, and reworked their system.
   - Fixed the "Still 4 bytes unread in DataPacket: 0x4c" spam in the debug console when someone is in a boat.
   - Fixed generation — all chunks now load properly. Joining the server will no longer hang on "Generating terrain."
   - Trees now generate normally, without being cut off at chunk edges.
   - Fixed a bug with leftover blocks after a dynamite explosion.
   - Fixed fall damage when landing with elytra.
   - Fixed a crash when the server tries to send a chunk to a disconnected player.
   - Fixed the "Got outdated pre-teleport movement from" spam before/after teleporting a player. Also fixed screen shake before/after teleporting a player. P.S. protection against teleport exploits via broken clients was not changed by these fixes.

  __API changes__

   > FloatingTextParticle changes
   >> It now extends the Entity class instead of the Particle class.<br/>

   >> Constructor arguments:<br/>
   >> Position $position, string $text = "", string $title = ""

   > Note
   >> The $level variable inside $position must be an instance of the Level class, otherwise you'll get an ``InvalidArgumentException``.
```PHP
   //To spawn the text for a player, use:
   $floatingTextParticle->spawnTo($player).
   //To remove the text from a player, use:
   $floatingTextParticle->despawnFrom($player).
```

------
   Example of using the new ``FloatingTextParticle``:

```PHP
   $x = 90;
   $y = 90;
   $z = 90;
   $level = Server::getInstance()->getDefaultLevel();
   $position = new Position($x, $y, $z, $level);
   $floatingText = new FloatingTextParticle($position, "Your text", "Your title");
   $floatingText->spawnTo($player); // you can also use spawnToAll() if you want to spawn the text for all players.
   // [!!] Note: the text will be spawned for all players on the server, but only players in the $level world will be able to see it
   $floatingText->setText("Your new text"); // the text updates instantly (automatically) for all players it was previously spawned for
   $floatingText->setTitle("Your new title"); // the title updates instantly (automatically) for all players it was previously spawned for
   $floatingText->despawnFrom($player); // you can also use despawnFromAll() if you want to despawn the text for all players.
   //Note: use $floatingText->close(); to fully remove the text from the world.
```

------
*1.0.7 pre-release*:

  __Important__
  - Fixed armor not showing when equipped via a plugin.
  - Fixed knockback (oops... turns out mob knockback was affecting player knockback — Marusel messed up 😬).
  - Added minecart pushing, so you can now "drive" it like in vanilla.
  - Fixed acacia wood crafting recipes.
  - Fixed numerous bugs, as well as mob knockback and gravity.
  - Fixed crashes caused by the McRegion.php, Anvil.php, and PMAnvil.php files.
  - Fixed a bug where identical items wouldn't stack.
  - Added the Server::getConsole() function, which returns a CommandReader.
  - Disabled flying mobs (not yet implemented, but spawning them caused a crash).
------

__To-do list__
 - Make cooked meat drop when a mob burns
 - Add villager trading
 - Add interactive buttons (added but not fully)
 - Add dungeon generation
 - Teach sheep to eat grass (the ground)
 - Add the Ender Dragon and make the End world like vanilla
 - Fix coordinate scaling (1 block in the Nether = 8 in the overworld)
 - Make beds explode in the End and the Nether
 - Improve the wither
 - Add experience drops from mobs

__Bug fixes to do__
 - Add shadows.
 - Fix generation bugs:
   - https://sun9-42.userapi.com/impf/8zCc080En6jMiXxTkV5IhPWPlmW_wQfh8iqUgQ/ic1rS-O9oWo.jpg?size=1920x485&quality=96&sign=c583e69b3a81c4cfb5cfa457e0afe910&type=album
   - https://sun9-1.userapi.com/impg/6YBBq4i9LZfxwkJSIiUc-TS7XEANcM0Xgxb7UA/-Da3XV0gddY.jpg?size=1920x1080&quality=96&sign=886a735b67d829a4f892125ae563d144&type=album
 - Fix the ice dupe
```
    1. Mine ice with a Silk Touch pickaxe
    2. Click on the same spot where it was
    3. A new ice block appears
```
