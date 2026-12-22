<?php

declare(strict_types=1);

namespace Acquia\Drupal\RecommendedSettings\Common;

use Symfony\Component\Filesystem\Path;

/**
 * Resolves site directories without bootstrapping Drupal.
 */
trait SiteUriTrait {

  /**
   * Determine an appropriate site subdir name to use for the provided uri.
   *
   * This code copied from SiteInstallCommands.php file.
   *
   * @param string $root
   *   The path to drupal docroot.
   * @param string $uri
   *   The site uri.
   *
   * @return string|false
   *   Returns the site uri.
   */
  private function getSitesSubdirFromUri(string $root, string $uri): string|false {
    if ($uri === '' || str_contains($uri, "\0") || preg_match('~(?:^|/)[.]{1,2}(?:/|$)|\\\\~', $uri)) {
      throw new \InvalidArgumentException('Invalid site URI.');
    }
    $dir = strtolower($uri);
    // Always accept simple uris (e.g. 'dev', 'stage', etc.)
    if (preg_match('#^[a-z0-9_-]*$#', $dir)) {
      return $dir;
    }
    // Strip off the protocol from the provided uri -- however,
    // now we will require that the sites subdir already exist.
    $dir = preg_replace('#[^/]*//#', '', $dir);
    if ($dir && !str_contains($dir, '/') && is_dir(Path::join($root . "/sites", $dir))) {
      return $dir;
    }

    // Find the dir from sites.php file.
    $sites_file = $root . '/sites/sites.php';
    if (file_exists($sites_file)) {
      $sites = [];
      include $sites_file;
      $uri = $this->prepareSiteUri($uri);
      if (!empty($sites) && array_key_exists($uri, $sites)) {
        $site = $sites[$uri];
        if (!is_string($site) || !preg_match('/^[a-zA-Z0-9_-][a-zA-Z0-9_.-]*$/D', $site)) {
          throw new \InvalidArgumentException('Invalid site directory in sites.php.');
        }
        return $site;
      }
    }
    // Fall back to default directory if it exists.
    if (file_exists(Path::join($root, 'sites', 'default'))) {
      return 'default';
    }

    return FALSE;
  }

  /**
   * Preparing site uri if --uri="https://www.example.com".
   *
   * @param string $uri
   *   Site uri in a url format.
   *
   * @return string
   *   Site uri with format port.domain.path or normal uri.
   */
  protected function prepareSiteUri(string $uri): string {
    // Checking whether the passed --uri from the command is valid url.
    if (filter_var($uri, FILTER_VALIDATE_URL) !== FALSE) {
      // Parsing url to retrieve url object.
      $parseUrl = parse_url($uri);
      // Initialize site uri.
      $siteUri = "";
      if (isset($parseUrl['port'])) {
        $siteUri = $parseUrl['port'] . ".";
      }
      if (isset($parseUrl['host'])) {
        $siteUri = $siteUri . $parseUrl['host'];
      }
      if (isset($parseUrl['path'])) {
        // Url consists of path then replace slash with dot.
        $siteUri = $siteUri . str_replace("/", ".", rtrim($parseUrl['path'], "/"));
      }
      // Return site uri as port.domain.path pattern.
      return trim($siteUri);
    }

    return $uri;
  }

}
