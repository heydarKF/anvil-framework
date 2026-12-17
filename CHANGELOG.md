# Changelog

All notable changes to Anvil Framework will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- GitHub Actions CI workflow (`.github/workflows/ci.yml`)
- PHPStan static analysis configuration (`phpstan.neon`)
- PHP CS Fixer code style configuration (`.php-cs-fixer.php`)
- EditorConfig (`.editorconfig`)
- Composer scripts for test, lint, analyse, migrate, seed, serve
- CONTRIBUTING.md contribution guide
- SECURITY.md security policy
- Makefile for common development tasks
- Complete `.env.example` with all configuration options

### Fixed
- `App\Models\User` now correctly extends `Core\Database\Model`
- Missing config files: `Config/app.php`, `Config/session.php`, `Config/storage.php`, `Config/cache.php`
- `bin/*` scripts now executable
- Migration system: added `database/migrations/` with initial migration
- Seeder system: added `App/Database/Seeds/PlatformSeeder`
- README: Fixed GitHub URL placeholder and test count
- Tests: Fixed bootstrap to use environment variables
- Schema: Added `migrations` table to drop list
- License year updated to 2024

### Changed
- Composer.json updated with dev dependencies and scripts
- Test suite uses environment-based database configuration

---

## [1.0.0] - 2024-XX-XX

### Added - Initial Release
- **Core Framework**
  - Lightweight, zero-dependency PHP framework (except Twig)
  - PSR-4 autoloading for Core and App namespaces
  - Dependency Injection Container
  - Configuration system with environment support

- **Routing**
  - Fast, regex-based router
  - Route groups with middleware
  - Named routes and URL generation
  - Route caching support
  - Closure and Controller action support

- **Database & ORM**
  - PDO-based Database abstraction
  - Query Builder with fluent interface
  - Active Record Model base class
  - Relationships: HasOne, HasMany, BelongsTo, BelongsToMany
  - Eager Loading support
  - Scopes (local and global)
  - Model Events (creating, created, updating, updated, deleting, deleted, saving, saved)
  - Soft Deletes
  - UUID and non-incrementing primary keys support
  - Attribute Casting (int, float, bool, string, array/json, date/datetime)

- **Authentication & Authorization**
  - Session-based authentication
  - Remember Me functionality
  - CSRF protection
  - Rate Limiting
  - RBAC (Role-Based Access Control) with permissions
  - Password hashing (bcrypt) with timing attack protection

- **Session Management**
  - File, database, cookie drivers
  - Encrypted session support
  - Flash data
  - Regeneration and secure cookies

- **Caching**
  - File, database, array, null drivers
  - Tag-based cache invalidation
  - Lock mechanism
  - PSR-16 compatible interface

- **Queue System**
  - Database queue driver
  - Job retries with backoff
  - Timeout handling
  - Failed jobs tracking
  - Worker command

- **Logging**
  - Multiple channels
  - Log levels (debug, info, notice, warning, error, critical, alert, emergency)
  - File rotation
  - DebugBar integration

- **Validation**
  - Fluent validation rules
  - Custom rules support
  - Arabic/Persian validation messages
  - File upload validation

- **File Storage**
  - Local filesystem driver
  - Public disk with symbolic links
  - Upload validation
  - Multiple disks support

- **View Layer (Twig)**
  - RTL native support
  - Persian (Jalali) date filters
  - Persian number filters
  - Human-readable time differences
  - URL helpers

- **Console**
  - Command infrastructure
  - Built-in commands: migrate, seed, queue:work, cron, make, list

- **Middleware**
  - Auth, Guest, CSRF, RBAC middleware
  - Global and route-specific middleware
  - Middleware parameters

- **Testing**
  - 525+ automated tests
  - Database schema setup/teardown
  - Test fixtures and helpers

- **Persian/RTL Support**
  - Jalali calendar conversion
  - Persian number formatting
  - RTL-ready Twig extensions
  - Persian validation messages

- **Security Features**
  - SQL Injection protection (prepared statements)
  - XSS protection (auto-escaping in Twig)
  - CSRF tokens
  - Rate limiting
  - Secure session handling
  - Password timing attack protection

---

## Version History Format

### Types of Changes
- **Added** for new features
- **Changed** for changes in existing functionality
- **Deprecated** for soon-to-be removed features
- **Removed** for now removed features
- **Fixed** for any bug fixes
- **Security** for vulnerability fixes

### Version Numbering
- **MAJOR** version for incompatible API changes
- **MINOR** version for backward-compatible functionality
- **PATCH** version for backward-compatible bug fixes