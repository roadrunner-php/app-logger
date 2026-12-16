# Changelog

## [2.0.0](https://github.com/roadrunner-php/app-logger/compare/1.3.2...2.0.0) (2026-12-16)


### ⚠ BREAKING CHANGES

* the Psalm types `TMessage` and `TContext` of `Logger` are removed, use `string|\Stringable` and `array<array-key, mixed>`.
* `LoggerException` is final and extends `\RuntimeException`. Connection, protocol and codec errors are thrown as `LoggerException`, with the goridge exception as the previous one.
* accept `Stringable` messages in `Logger::info()` ([#25](https://github.com/roadrunner-php/app-logger/issues/25))

### Bug Fixes

* accept `Stringable` messages in `Logger::info()` ([#25](https://github.com/roadrunner-php/app-logger/issues/25)) ([2ed1fc7](https://github.com/roadrunner-php/app-logger/commit/2ed1fc7e956cbd03352c90b0b088b43194a352fc))
* keep context values that cannot be encoded ([#36](https://github.com/roadrunner-php/app-logger/issues/36)) ([1bf175c](https://github.com/roadrunner-php/app-logger/commit/1bf175cc57654e9a615dcaecd6a6292f3a4362fa))
* log entries with invalid UTF-8 ([#35](https://github.com/roadrunner-php/app-logger/issues/35)) ([af3133e](https://github.com/roadrunner-php/app-logger/commit/af3133eed3d76c3597e3e185bba8cba9dcf0f02a))
* use less memory to clean large strings with invalid UTF-8 ([#40](https://github.com/roadrunner-php/app-logger/issues/40)) ([612602f](https://github.com/roadrunner-php/app-logger/commit/612602fe49cf24f0282d68566b507dde188a90fb))
* wrap connection and codec errors into `LoggerException` ([#33](https://github.com/roadrunner-php/app-logger/issues/33)) ([03f2605](https://github.com/roadrunner-php/app-logger/commit/03f2605b5697d547e168039e008e5b8b88c45e09))


### Documentation

* describe error handling and the upgrade to 2.0 ([#38](https://github.com/roadrunner-php/app-logger/issues/38)) ([9ec713c](https://github.com/roadrunner-php/app-logger/commit/9ec713cbcd0fce40d996eb127fabd17ddb7dca72))


### Code Refactoring

* mark the public API and document its contract ([#37](https://github.com/roadrunner-php/app-logger/issues/37)) ([49a4b7a](https://github.com/roadrunner-php/app-logger/commit/49a4b7a3d4690530b162b0d5892b2b2fe2982a06))
* move Psalm to vendor-bin and upgrade to Psalm 7 ([#23](https://github.com/roadrunner-php/app-logger/issues/23)) ([42a72f9](https://github.com/roadrunner-php/app-logger/commit/42a72f95c099f4fa0d137b30cb0b2b94e652ed83))

## [1.3.2](https://github.com/roadrunner-php/app-logger/compare/1.3.1...1.3.2) (2026-11-03)


### Bug Fixes

* send arrays and objects as JSON without escaped slashes and unicode ([#20](https://github.com/roadrunner-php/app-logger/issues/20)) ([85087ab](https://github.com/roadrunner-php/app-logger/commit/85087abfb65adce815060ddbc3f36946e9a0624d))

## [1.3.1](https://github.com/roadrunner-php/app-logger/compare/1.3.0...1.3.1) (2026-10-19)


### Bug Fixes

* require roadrunner/roadrunner instead of spiral/roadrunner ([83cf5eb](https://github.com/roadrunner-php/app-logger/commit/83cf5ebc598fddbc15c3c05cff0612e9b8908258))

## [1.3.0](https://github.com/roadrunner-php/app-logger/compare/1.2.0...1.3.0) (2026-10-10)


### Features

* migrate tests to Testo, require PHP 8.2 ([#12](https://github.com/roadrunner-php/app-logger/issues/12)) ([0bb487c](https://github.com/roadrunner-php/app-logger/commit/0bb487c86884282c8bc12beb72c4b83f56af7c63))
* rename the package to roadrunner/app-logger ([#17](https://github.com/roadrunner-php/app-logger/issues/17)) ([5c30770](https://github.com/roadrunner-php/app-logger/commit/5c307705cc743e6fe3c0ded390aa5a506fdda0d4))
* support RoadRunner v3 ([0ef8360](https://github.com/roadrunner-php/app-logger/commit/0ef83604eed1f89e231b76e4959f6c5378c79c94))


### Documentation

* refresh README header and installation section ([76f10f4](https://github.com/roadrunner-php/app-logger/commit/76f10f48d2ba1d0ec04988da39066b7b02763ce7))


### Code Refactoring

* resolve psalm errors instead of suppressing them ([#16](https://github.com/roadrunner-php/app-logger/issues/16)) ([837de58](https://github.com/roadrunner-php/app-logger/commit/837de58eb2207247c37459ad2c51d37f9de46ea0))
