<?php

declare(strict_types=1);

#############################################################################
# imdbGraphQLPHP                                 ed (github user: duck7000) #
# written by ed (duck7000)                                                  #
# ------------------------------------------------------------------------- #
# This program is free software; you can redistribute and/or modify it      #
# under the terms of the GNU General Public License (see doc/LICENSE)       #
#############################################################################

namespace Imdb;

use Psr\SimpleCache\CacheInterface;
use Psr\Log\LoggerInterface;
use Imdb\GraphQL;
use Imdb\Image;

/**
 * episode related functions for Title episode()
 * @author Ed
 */
class EpisodeFunctions
{

    protected array $episodesResults = array();
    protected Image $imageFunctions;
    private string $id;
    private $config;
    private $graphql;
    private $cache;
    private $logger;

    /**
     */
    public function __construct(string $id, $cache, $logger, $config)
    {
        $this->id = $id;
        $this->config = $config;
        $this->cache = $cache;
        $this->logger = $logger;
        $this->graphql = new GraphQL($this->cache, $this->logger, $this->config);
        $this->imageFunctions = new Image();
    }

    /**
     * Get the tv show episodes of this title
     * @note The array keys reflects the real season and episodenumber! Episodes can start at 0 (pilot episode)
     * @param bool $thumb true: thumbnail (cropped from center 224x126), false: large (max width 1000 pixels)
     * @param bool $yearbased episodes, true: by year, false: by season, default: false
     * @return array
     *      [1] array        can be seasonnumber, year or -1 (Unknown)
     *          [1] array          can be episodenumber or -1 (Unknown)
     *              [imdbid]        string|null
     *              [title]         string|null
     *              [airdate]       string (e.g. 7 jun. 2010)
     *              [airdateParts]  array
     *                  [day]    int|null
     *                  [month]  int|null
     *                  [year]   int|null
     *              [plot]     string|null
     *              [season]   string can be seasonnumber, year or -1 (Unknown)
     *              [episode]  string can be episodenumber or -1 (Unknown)
     *              [imgUrl]   string|null
     */
    public function getEpisode(bool $thumb, bool $yearbased): array
    {
            // Check if season or year based
            $seasonsData = $this->seasonYearCheck($yearbased);
            if ($seasonsData === false) {
                return $this->episodesResults;
            }
            if (
                is_array($seasonsData)
                && count($seasonsData) > 0
            ) {
                foreach ($seasonsData as $seasonsDataEdge) {
                    if (empty($seasonsDataEdge->node->text)) {
                        return $this->episodesResults;
                    }
                    $seasonYear = $seasonsDataEdge->node->text;
                    $filter = $this->buildFilter($seasonYear);
                    if ($seasonYear == "Unknown") { //this is intended capitol
                        $seasonYear = -1;
                    }
                    // Get all episodes from one season or year
                    $episodesData = $this->graphql->graphQlGetAllEpisodes("tt$this->id", $filter);
                    $episodes = array();
                    foreach ($episodesData as $edge) {
                        $dateParts = array(
                            'day' => $edge->node->releaseDate->day ?? null,
                            'month' => $edge->node->releaseDate->month ?? null,
                            'year' => $edge->node->releaseDate->year ?? null
                        );
                        $airDate = $this->buildDateString($dateParts);
                        $epNumber = null;
                        if (isset($edge->node->series->displayableEpisodeNumber->episodeNumber->episodeNumber)) {
                            $epNumber = $edge->node->series->displayableEpisodeNumber->episodeNumber->episodeNumber;
                            // Unknown episodes get a number to keep them separate.
                            if ($epNumber == "unknown") {
                                $epNumber = -1;
                            }
                        }
                        $imgUrl = null;
                        if (!empty($edge->node->primaryImage->url)) {
                            $img = str_replace('.jpg', '', $edge->node->primaryImage->url);
                            if ($thumb === true) {
                                $fullImageWidth = $edge->node->primaryImage->width;
                                $fullImageHeight = $edge->node->primaryImage->height;
                                $newImageWidth = $this->config->episodeThumbnailWidth;
                                $newImageHeight = $this->config->episodeThumbnailHeight;
                                $parameter = $this->imageFunctions->resultParameter(
                                    $fullImageWidth,
                                    $fullImageHeight,
                                    $newImageWidth,
                                    $newImageHeight
                                );
                                $imgUrl = $img . $parameter;
                            } else {
                                $imgUrl = $img . 'QL100_SX1000_.jpg';
                            }
                        }
                        $episode = array(
                                'imdbid' => isset($edge->node->id) ? str_replace('tt', '', $edge->node->id) : null,
                                'title' => $edge->node->titleText->text ?? null,
                                'airdate' => $airDate,
                                'airdateParts' => $dateParts,
                                'plot' => $edge->node->plot->plotText->plainText ?? null,
                                'season' => $seasonYear,
                                'episode' => $epNumber,
                                'imgUrl' => $imgUrl
                            );
                        $episodes[$epNumber] = $episode;
                    }
                    $this->episodesResults[$seasonYear] = $episodes;
                }
            }
        return $this->episodesResults;
    }

    #----------------------------------------------------------[ Helper methods ]---
    /**
     * Build filter constraint for episode()
     * @param string $seasonYear node->text from season or year
     * @return string
     */
    public function buildFilter(string $seasonYear): string
    {
        if (strlen($seasonYear) === 4) {
            // year based Tv Series
            $filter = 'filter:{releasedOnOrAfter:{day:1,month:1,year:' . $seasonYear . '},'
                              . 'releasedOnOrBefore:{day:31,month:12,year:' . $seasonYear . '}}';
        } else {
            // To fetch data from unknown seasons/years
            if ($seasonYear == "Unknown") { //this is intended capitol
                $SeasonUnknown = "unknown"; //this is intended not capitol
                $seasonFilter = "";
            } else {
                $seasonFilter = $seasonYear;
                $SeasonUnknown = "";
            }
            $filter = 'filter:{includeSeasons:["' . $seasonFilter . '","' . $SeasonUnknown . '"]}';
        }
        return $filter;
    }

    /** Check if TV Series season or year based is wanted by the user
     * @param bool $yearbased episodes, true: by year, false: by season
     * @return array|false
     */
    private function seasonYearCheck(bool $yearbased): array|false
    {
        $querySeasons = <<<EOF
query Seasons(\$id: ID!) {
  title(id: \$id) {
    episodes {
      displayableSeasons(first: 9999) {
        edges {
          node {
            text
          }
        }
      }
      displayableYears(first: 9999) {
        edges {
          node {
            text
          }
        }
      }
    }
  }
}
EOF;
        $seasonsData = $this->graphql->query($querySeasons, "Seasons", ["id" => "tt$this->id"]);
        if (!empty($seasonsData->title->episodes)) {
            if ($yearbased === false) {
                $data = $seasonsData->title->episodes->displayableSeasons->edges;
            } else {
                $data = $seasonsData->title->episodes->displayableYears->edges;
            }
        } else {
            return false;
        }
        return $data;

    }

    /**
     * build date string for episode()
     * @param array $date input date array(['day'], ['month'], ['year'])
     * @return string $airDate e.g. '20 jan. 2008'
     */
    private function buildDateString(array $date): string
    {
        $airDate = '';
        if (!empty($date['day'])) {
            $airDate .= $date['day'];
            if (!empty($date['month'])) {
                $airDate .= ' ';
            }
        }
        if (!empty($date['month'])) {
            $airDate .= date('M', mktime(0, 0, 0, $date['month'], 10)) . '.';
            if (!empty($date['year'])) {
                $airDate .= ' ';
            }
        }
        if (!empty($date['year'])) {
            $airDate .= $date['year'];
        }
        return $airDate;
    }

}
