# php-runtime-support Specification

## Purpose

Defines which PHP versions the library installs and runs on, and what callers can rely on when they run it on any of those versions.

## Requirements

### Requirement: Minimum supported PHP version is 8.3
The library SHALL install on PHP 8.3 and every later PHP 8 minor release, and SHALL refuse to install on releases before 8.3. Raising the minimum is a breaking change and SHALL happen only in a release marked as breaking.

#### Scenario: Installing on the minimum version
- **WHEN** a project running PHP 8.3 requires the package
- **THEN** Composer resolves and installs it

#### Scenario: Installing on an older version
- **WHEN** a project running PHP 8.2 requires the package
- **THEN** Composer refuses to install it because of the PHP version constraint

#### Scenario: Installing on the newest release
- **WHEN** a project running PHP 8.6 requires the package
- **THEN** Composer resolves and installs it

### Requirement: Every supported PHP version is verified
Every change SHALL pass the unit suite and static analysis on PHP 8.3, 8.4, 8.5 and 8.6. On PHP 8.3, the unit suite SHALL also pass with the lowest dependency versions the package constraints allow.

#### Scenario: A change is verified on each supported version
- **WHEN** a change is proposed to the main branch
- **THEN** the unit suite and static analysis run and pass on PHP 8.3, 8.4, 8.5 and 8.6

#### Scenario: A change is verified against the lowest dependency versions
- **WHEN** a change is proposed to the main branch
- **THEN** on PHP 8.3, the unit suite also runs and passes with the lowest dependency versions the constraints allow

### Requirement: The library runs warning-free on every supported version
On each supported PHP version, library code SHALL NOT emit PHP warnings, notices or deprecations during normal operation or while rejecting invalid input.

#### Scenario: Rejecting a NaN money amount
- **WHEN** a money amount of NaN is constructed on any supported version, including 8.5 and 8.6, which warn when NaN is coerced to a string
- **THEN** construction fails with an invalid-argument error whose message reads `Money amount must be a finite number; got NAN.`
- **AND** no PHP warning is emitted

#### Scenario: Rejecting an infinite money amount
- **WHEN** a money amount of positive or negative infinity is constructed on any supported version
- **THEN** construction fails with an invalid-argument error whose message ends in `got INF.` or `got -INF.` respectively
- **AND** no PHP warning is emitted

### Requirement: Library code stays compatible with the minimum version
Library code SHALL use only language features and standard functions available in PHP 8.3, even when it is developed or tested on a newer version.

#### Scenario: Syntax newer than the minimum is introduced
- **WHEN** library code uses syntax introduced after PHP 8.3 (for example a property hook or the pipe operator)
- **THEN** static analysis rejects the change on every supported version

#### Scenario: A standard function newer than the minimum is introduced
- **WHEN** library code calls a standard function introduced after PHP 8.3 (for example `array_find()`)
- **THEN** verification on PHP 8.3 rejects the change
