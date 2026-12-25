<?php

declare(strict_types=1);

#############################################################################
# PHP GraphQL API                                             (c) Tboothman #
# written by Tom Boothman                                                   #
# @author Ed                                                                #
# ------------------------------------------------------------------------- #
# This program is free software; you can redistribute and/or modify it      #
# under the terms of the GNU General Public License (see doc/LICENSE)       #
#############################################################################

namespace Imdb;

use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * Accessing Movie information through GraphQL
 * @author Tom Boothman
 * @author Ed (duck7000)
 */
class GraphQL
{
    /**
     * @var object CacheInterface
     */
    private $cache;

    /**
     * @var object LoggerInterface
     */
    private $logger;

    /**
     * @var object Config
     */
    private $config;

    /**
     * GraphQL constructor.
     * @param object CacheInterface $cache
     * @param object LoggerInterface $logger
     * @param object Config $config
     */
    public function __construct($cache, $logger, $config)
    {
        $this->cache = $cache;
        $this->logger = $logger;
        $this->config = $config;
    }

    /**
     * query request and check if cache can be used
     * @param string $query
     * @param string|null $qn property name
     * @param array $variables
     * @return object
     */
    public function query(string $query, ?string $qn = null, array $variables = array()): object
    {
        $localeSuffix = '';
        if ($this->config->useLocalization === true) {
            $localeSuffix = '-' . preg_replace(
                '/[^a-z0-9]+/',
                '_',
                strtolower($this->config->country . '_' . $this->config->language)
            );
        }
        $key = "gql.$qn." . ($variables ? json_encode($variables) : '') . md5($query) . $localeSuffix . ".json";
        $fromCache = $this->cache->get($key);
        if ($fromCache != null) {
            return json_decode($fromCache);
        }
        // strip spaces from query due to hosters request limit
        $fullQuery = implode("\n", array_map('trim', explode("\n", $query)));
        $result = $this->doRequest($fullQuery, $qn, $variables);
        $this->cache->set($key, json_encode($result));
        return $result;
    }

    /**
     * Fetch all data if paginated so all data is collected
     * @param string $imdbID from calling class incl nm or tt!
     * @param string $queryName The cached query name
     * @param string $fieldName The field on name you want to get
     * @param string $endpointName The required endpoint (e.g. title or name)
     * @param string $nodeQuery Graphql query that fits inside node { }
     * @param string $filter Add's extra Graphql query filters like categories
     * @return array
     */
    public function graphQlGetAll(
        string $imdbID,
        string $queryName,
        string $fieldName,
        string $endpointName,
        string $nodeQuery,
        string $filter = ''
    ): array
    {
        $query = <<<EOF
query $queryName(\$id: ID!, \$after: ID) {
  $endpointName(id: \$id) {
    $fieldName(first: 9999, after: \$after$filter) {
      edges {
        node {
          $nodeQuery
        }
      }
      pageInfo {
        endCursor
        hasNextPage
      }
    }
  }
}
EOF;
        // strip spaces from query due to hosters request limit
        $fullQuery = implode("\n", array_map('trim', explode("\n", $query)));
        $endCursor = null;
        $hasNextPage = true;
        $edges = array();
        while ($hasNextPage) {
            $data = $this->query($fullQuery, $queryName, ["id" => $imdbID, "after" => $endCursor]);
            if ( isset( $data->{$endpointName}->{$fieldName} ) ) {
                $edges = array_merge($edges, $data->{$endpointName}->{$fieldName}->edges);
                $hasNextPage = $data->{$endpointName}->{$fieldName}->pageInfo->hasNextPage;
                $endCursor = $data->{$endpointName}->{$fieldName}->pageInfo->endCursor;
            }
        }
        return $edges;
    }

    /**
     * Get all episodes of a title
     * @param string $imdbID imdbid from title class incl tt!
     * @param string $filter add filter options to query
     * @return array
     */
    public function graphQlGetAllEpisodes(string $imdbID, string $filter): array
    {
        $query = <<<EOF
query Episodes(\$id: ID!, \$after: ID) {
  title(id: \$id) {
    episodes {
      episodes(first: 9999, after: \$after $filter) {
        edges {
          node {
            id
            titleText {
              text
            }
            plot {
              plotText {
                plainText
              }
            }
            primaryImage {
              url
              width
              height
            }
            releaseDate {
              day
              month
              year
            }
            series {
              displayableEpisodeNumber {
                episodeNumber {
                  episodeNumber
                }
              }
            }
          }
        }
        pageInfo {
          endCursor
          hasNextPage
        }
      }
    }
  }
}
EOF;
        // strip spaces from query due to hosters request limit
        $fullQuery = implode("\n", array_map('trim', explode("\n", $query)));
        $endCursor = null;
        $hasNextPage = true;
        $edges = array();
        while ($hasNextPage) {
            $data = $this->query($fullQuery, "Episodes", ["id" => $imdbID, "after" => $endCursor]);
            $edges = array_merge($edges, $data->title->episodes->episodes->edges);
            $hasNextPage = $data->title->episodes->episodes->pageInfo->hasNextPage;
            $endCursor = $data->title->episodes->episodes->pageInfo->endCursor;
        }
        return $edges;
    }

    /**
     * Execute request
     * @param string $query
     * @param string|null $queryName
     * @param array $variables
     * @return object
     */
    private function doRequest(string $query, ?string $queryName = null, array $variables = array()): object
    {
        $request = new Request('https://api.graphql.imdb.com/', $this->config);
        $request->addHeaderLine("Content-Type", "application/json");
        $request->addHeaderLine("x-imdb-client-name", "imdb-web-next-localized");
        if ($this->config->useLocalization === true) {
            if (!empty($this->config->country)) {
                $request->addHeaderLine("X-Imdb-User-Country", $this->config->country);
            }
            if (!empty($this->config->language)) {
                $request->addHeaderLine("X-Imdb-User-Language", $this->config->language);
            }
        }
        $payload = json_encode(
            array(
                'operationName' => $queryName,
                'query' => $query,
                'variables' => (object) $variables // apparently $variables needs to be an object
            )
        );
        $this->logger->info("[GraphQL] Requesting $queryName");
        $request->post($payload);
        if (200 == $request->getStatus()) {
            return json_decode($request->getResponseBody())->data;
        } else {
            $this->logger->error( '[GraphQL] Failed to retrieve query ' . $queryName . ' Response headers: ' . implode( ' ', $request->getLastResponseHeaders() ) . ' Response body: ' . $request->getResponseBody() );
            if ($this->config->throwHttpExceptions) {
                // Some classes don't use imdbId like Chart, Trailers, Calendar and KeywordSearch
                $imdbErrorID = !isset($variables['id']) ? 'n/a' : $variables['id'];
                throw new \Exception("Failed to retrieve query [$queryName] , IMDb id [$imdbErrorID]");
            } else {
                return new \StdClass();
            }
        }
    }

}
