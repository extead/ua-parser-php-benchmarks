<?php

declare(strict_types=1);

use DeviceDetector\DeviceDetector;
use DeviceDetector\Parser\Client\Browser;
use Extead\UAParser\UAParser as Parser;
use UAParser\UserAgentParser;

// A null package identifies the sibling checkout. Only full drivers return a device model.
const PARSERS = [
    'ua-parser-php' => null,
    'donatj' => 'donatj/phpuseragentparser',
    'uap-php' => 'ua-parser/uap-php',
    'Matomo' => 'matomo/device-detector',
    'WhichBrowser' => 'whichbrowser/parser',
    'Foroco' => 'foroco/php-browser-detection',
    'Wolfcast' => 'wolfcast/browser-detection',
];
const FULL_PARSERS = ['ua-parser-php', 'uap-php', 'Matomo', 'WhichBrowser'];

function driver(string $task, string $name): Closure
{
    if ($task === 'browser') {
        switch ($name) {
            case 'ua-parser-php':
                return static function ($ua) {
                    $b = Parser::parseBrowser($ua);
                    return [$b['name'], $b['major']];
                };
            case 'Foroco':
                $parser = new foroco\BrowserDetection();
                return static function ($ua) use ($parser) {
                    $b = $parser->getBrowser($ua);
                    return [$b['browser_name'], (int) $b['browser_version']];
                };
            case 'Wolfcast':
                $parser = new Wolfcast\BrowserDetection();
                return static function ($ua) use ($parser) {
                    $parser->setUserAgent($ua);
                    return [$parser->getName(), explode('.', (string) $parser->getVersion(), 2)[0]];
                };
            case 'WhichBrowser':
                return static function ($ua) {
                    $b = (new WhichBrowser\Parser($ua))->browser;
                    return [$b->name, $b->version?->getMajor()];
                };
            case 'donatj':
                return static function ($ua) {
                    $b = donatj\UserAgent\parse_user_agent($ua);
                    return [$b['browser'], explode('.', $b['version'] ?? '', 2)[0]];
                };
            case 'uap-php':
                $parser = UserAgentParser::create();
                return static function ($ua) use ($parser) {
                    $b = $parser->parseUserAgent($ua);
                    return [$b->family, $b->major];
                };
            case 'Matomo':
                $parser = new Browser();
                return static function ($ua) use ($parser) {
                    $parser->setUserAgent($ua);
                    $b = $parser->parse();
                    return [$b['name'] ?? null, explode('.', $b['version'] ?? '', 2)[0]];
                };
        }
    } elseif ($task === 'full') {
        switch ($name) {
            case 'WhichBrowser':
                return static function ($ua) {
                    $r = new WhichBrowser\Parser($ua);
                    return [$r->browser->name, $r->browser->version?->getMajor(), $r->os->name, $r->device->model];
                };
            case 'ua-parser-php':
                $parser = new Parser('');
                return static function ($ua) use ($parser) {
                    $r = $parser->setUA($ua)->getResult();
                    return [$r['browser']['name'], $r['browser']['major'], $r['os']['name'], $r['device']['model']];
                };
            case 'uap-php':
                $parser = UAParser\Parser::create();
                return static function ($ua) use ($parser) {
                    $r = $parser->parse($ua);
                    return [$r->ua->family, $r->ua->major, $r->os->family, $r->device->model];
                };
            case 'Matomo':
                $parser = new DeviceDetector();
                $parser->skipBotDetection();
                return static function ($ua) use ($parser) {
                    $parser->setUserAgent($ua);
                    $parser->parse();
                    $client = $parser->getClient();
                    return [$client['name'] ?? null, explode('.', $client['version'] ?? '', 2)[0],
                        $parser->getOs('name'), $parser->getModel()];
                };
        }
    }
    throw new InvalidArgumentException("$task / $name");
}
