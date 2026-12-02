__Aquamarine is multifunctional software for running Minecraft: PE servers.__

• <a href="https://github.com/Aquamarine-Team/Aquamarine/blob/stable/CHANGELOG.md">
Latest changelog.
</a>

***
__Supported versions__:

- Minecraft Pocket Edition v1.1.X
- Minecraft Windows 10 Edition v1.1.5.0

***

### Main features (AI-generated list based on the changelog):
#### 🟢 Gameplay and mechanics

- Ender Dragon implemented (vanilla behavior, but without auto-spawn)
- Vanilla Ender Crystals
- Vanilla Nether portals implemented (1 block in the Nether = 8 blocks in the overworld)
- Vanilla minecart and boat behavior (riding on rails, turns, with a player, etc.)
- Minecarts with a chest and a hopper (full functionality)
- Fishing rod implemented
- Vanilla mobs (most of them) and their spawning
- Vanilla creeper glow when ignited
- TNT and TNT minecarts can be ignited by a bow with "Flame"
- Vanilla totem effects
- Vanilla arrows
- Bouncy blocks work on the server side
- Correct block breaking time
- Vanilla chorus plants
- Vanilla wither (can break blocks, doesn't break bedrock)
- Purpur pillar implemented

#### ⚡ Performance and multithreading

- Multithreaded world provider (chunks load/save asynchronously)
- Entity update queue — tick limiting, so the server doesn't lag when there are many entities
- Limit on the number of blocks updated per second (no lag from water/lava)
- Mob optimization: they only tick when a player is nearby
- Identical dropped items stack into a single entity

#### 🛡️ Security and protection

- JWT verification and LoginPacket encryption implemented
- Improved protection against DDoS and broken clients
- Encryption between client and server
- Fixed all known dupes (anvil, enchanting table, etc.)

#### 🔧 Fixes

- Fixed crafting recipes in the classic interface (coal block, diamond block, etc.)
- Beds keep their color after breaking
- Ice no longer melts in the Nether
- Fixed horse, cow, and golem bugs
- Fixed generation (trees no longer cut off at chunk edges, no freezing on join)
- Fixed anvil and enchanting table behavior

#### 🧩 API and development

- Added events: `EndermanBlockTakeEvent`, `EndermanBlockPlaceEvent`, `WitherBlockBreakEvent`, `HopperItemTakeEvent`, `EntityGenerateEvent`, `ServerShutdownEvent`, `PlayerUsePortalEvent`, `EntityBlockBounceEvent`
- Added `AsyncClosureTask` for asynchronous code execution
- Updated `FloatingTextParticle` (now extends `Entity`, tied to a specific world)
- Core updated to PHP 8.3, RakLib 0.15.0, pmmpthread 6.x
- RAM usage monitoring by file added to the `/status` command
---------

Our VKontakte community:<br/>
– <a href="https://vk.com/aquamarine.team">
Aquamarine Team
</a>

---------
