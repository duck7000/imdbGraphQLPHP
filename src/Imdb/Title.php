<?php

declare(strict_types=1);

#############################################################################
# imdbGraphQLPHP                                 ed (github user: duck7000) #
# written & maintained by ed (github user: duck7000)                        #
# ------------------------------------------------------------------------- #
# This program is free software; you can redistribute and/or modify it      #
# under the terms of the GNU General Public License (see doc/LICENSE)       #
#############################################################################

namespace Imdb;

use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Imdb\Image;
use Imdb\KeywordFunctions;

/**
 * A title on IMDb
 * @author Georgos Giagas
 * @author Izzy (izzysoft AT qumran DOT org)
 * @author Ed
 */
class Title extends MdbBase
{

    protected Image $imageFunctions;
    protected KeywordFunctions $keywordFunctions;
    protected array $akas = array();
    protected array $releaseDates = array();
    protected array $countries = array();
    protected array $creditsCast = array();
    protected array $creditsPrincipal = array();
    protected array $creditsComposer = array();
    protected array $creditsStunts = array();
    protected array $creditsThanks = array();
    protected array $creditsVisualEffects = array();
    protected array $creditsSpecialEffects = array();
    protected array $creditsVoiceActor = array();
    protected array $creditsDirector = array();
    protected array $creditsProducer = array();
    protected array $creditsWriter = array();
    protected array $creditsCinematographer = array();
    protected array $languages = array();
    protected array $interestKeywords = array();
    protected array $interests = array();
    protected array $keywords = array();
    protected string $mainPoster = '';
    protected string $mainPosterThumb = '';
    protected string $mainPlotoutline = '';
    protected array $mainTitleYearMovietype = array();
    protected int $mainTop250 = 0;
    protected array $mainRatingVotes = array();
    protected array $mainMetacritics = array();
    protected array $mainRank = array();
    protected array $mainPhoto = array();
    protected array $trailers = array();
    protected array $videos = array();
    protected array $mainAwards = array();
    protected array $awards = array();
    protected array $genres = array();
    protected array $quotes = array();
    protected array $recommendations = array();
    protected array $runtimes = array();
    protected array $mpaas = array();
    protected array $parentsGuide = array();
    protected array $plot = array();
    protected array $seasonEpisodes = array();
    protected array $soundtracks = array();
    protected array $taglines = array();
    protected array $trivias = array();
    protected bool $isOngoing = false;
    protected array $goofs = array();
    protected array $crazyCredits = array();
    protected array $locations = array();
    protected array $companyCredit = array();
    protected array $connections = array();
    protected array $externalSites = array();
    protected array $productionBudget = array();
    protected array $grosses = array();
    protected array $alternateversions = array();
    protected array $techSpec = array();
    protected array $featuredReviews = array();
    protected array $faqs = array();
    protected bool $isAdult = false;
    protected array $watchOption = array();
    protected string $status = '';
    protected array $news = array();

    /**
     * @param string $id IMDb ID. e.g. 285331 for https://www.imdb.com/title/tt0285331/
     * @param object Config $config OPTIONAL override default config
     * @param object LoggerInterface $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param object CacheInterface $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(string $id, ?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
        parent::__construct($config, $logger, $cache);
        $this->setid($id);
        $this->imageFunctions = new Image();
        $this->keywordFunctions = new KeywordFunctions($this->imdbID, $this->cache, $this->logger, $this->config);
    }

    #-------------------------------------------------------------[ Title, originalTitle, year, endYear and movietype ]---
    /**
     * Get title, originalTitle, year, endYear and movietype data in one method
     * @return array
     *     [title]          string|null
     *     [originalTitle]  string|null
     *     [year]           int|null
     *     [endYear]        int|null
     *     [movietype]      string|null
     */
    public function titleYearMovietype(): array
    {
        $query = <<<EOF
query TitleYearMovietype(\$id: ID!) {
  title(id: \$id) {
    titleText {
      text
    }
    originalTitleText {
      text
    }
    titleType {
      text
    }
    releaseYear {
      year
      endYear
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "TitleYearMovietype", ["id" => "tt$this->imdbID"]);
        $this->mainTitleYearMovietype = array(
            'title' => isset($data->title->titleText->text)
                ? trim(str_replace('"', ':', trim($data->title->titleText->text, '"')))
                : null,
            'originalTitle' => isset($data->title->originalTitleText->text)
                ? trim(str_replace('"', ':', trim($data->title->originalTitleText->text, '"')))
                : null,
            'year' => $data->title->releaseYear->year ?? null,
            'endYear' => $data->title->releaseYear->endYear ?? null,
            'movietype' => $data->title->titleType->text ?? null
        );
        return $this->mainTitleYearMovietype;
    }

    #---------------------------------------------------------------[ Runtime ]---
    /**
     * Retrieve all runtimes and their descriptions
     * @note time: minutes, country: for alternate cuts, annotations: comments
     * @return array
     *     [0] array
     *          [time]          int|null 104
     *          [annotations]   array
     *          [country]       string|null
     */
    public function runtime(): array
    {
        if (empty($this->runtimes)) {
            $query = <<<EOF
query Runtimes(\$id: ID!) {
  title(id: \$id) {
    runtimes(first: 9999) {
      edges {
        node {
          attributes {
            text
          }
          country {
            text
          }
          seconds
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Runtimes", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->runtimes->edges)
                && is_array($data->title->runtimes->edges)
                && count($data->title->runtimes->edges) > 0
            ) {
                foreach ($data->title->runtimes->edges as $edge) {
                    $attributes = array();
                    if (
                        isset($edge->node->attributes)
                        && is_array($edge->node->attributes)
                        && count($edge->node->attributes) > 0
                    ) {
                        foreach ($edge->node->attributes as $attribute) {
                            if (!empty($attribute->text)) {
                                $attributes[] = $attribute->text;
                            }
                        }
                    }
                    $this->runtimes[] = array(
                        'time' => isset($edge->node->seconds) ? $edge->node->seconds / 60 : null,
                        'annotations' => $attributes,
                        'country' => $edge->node->country->text ?? null
                    );
                }
            }
        }
        return $this->runtimes;
    }

    #----------------------------------------------------------[ Rating Votes ]---
    /**
     * Get movie rating and votes
     * @return array
     *     [rating] float|0
     *     [votes]  int|0
     */
    public function ratingVotes(): array
    {
        if (empty($this->mainRatingVotes)) {
            $query = <<<EOF
query RatingVotes(\$id: ID!) {
  title(id: \$id) {
    ratingsSummary {
      aggregateRating
      voteCount
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "RatingVotes", ["id" => "tt$this->imdbID"]);
            $this->mainRatingVotes = array(
                'rating' => $data->title->ratingsSummary->aggregateRating ?? 0,
                'votes' => $data->title->ratingsSummary->voteCount ?? 0
            );
        }
        return $this->mainRatingVotes;
    }

    #----------------------------------------------------------[ Metacritics ]---
    /**
     * Get metacritic data like score and reviews
     * @return array
     *     [url]            string|null
     *     [score]          int|0
     *     [reviewCount]    int|0
     *     [reviews]        array
     *          [0] array
     *              [reviewer]  string|null
     *              [score]     int|null
     *              [quote]     string|null
     *              [siteName]  string|null
     *              [siteUrl]   string|null
     */
    public function metacritic(): array
    {
        if (empty($this->mainMetacritics)) {
            $query = <<<EOF
query Metacritic(\$id: ID!) {
  title(id: \$id) {
    metacritic {
      url
      metascore {
        score
        reviewCount
      }
      reviews(first:9999) {
        edges {
          node {
            reviewer
            score
            site
            url
            quote {
              value
            }
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Metacritic", ["id" => "tt$this->imdbID"]);
            $reviews = array();
            if (
                isset($data->title->metacritic->reviews->edges)
                && is_array($data->title->metacritic->reviews->edges)
                && count($data->title->metacritic->reviews->edges) > 0
            ) {
                foreach ($data->title->metacritic->reviews->edges as $edge) {
                    $reviews[] = array(
                        'reviewer' => $edge->node->reviewer ?? null,
                        'score' => $edge->node->score ?? 0,
                        'quote' => $edge->node->quote->value ?? null,
                        'siteName' => $edge->node->site ?? null,
                        'siteUrl' => $edge->node->url ?? null
                    );
                }
            }
            $this->mainMetacritics = array(
                'url' => $data->title->metacritic->url ?? null,
                'score' => $data->title->metacritic->metascore->score ?? 0,
                'reviewCount' => $data->title->metacritic->metascore->reviewCount ?? 0,
                'reviews' => $reviews
            );
        }
        return $this->mainMetacritics;
    }

    #----------------------------------------------------------[ Popularity ]---
    /**
     * Get movie popularity rank
     * @return array
     *     [currentRank]        int|null
     *     [changeDirection]    string|null
     *     [difference]         int|null
     */
    public function rank(): array
    {
        if (empty($this->mainRank)) {
            $query = <<<EOF
query Rank(\$id: ID!) {
  title(id: \$id) {
    meterRanking {
      currentRank
      rankChange {
        changeDirection
        difference
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Rank", ["id" => "tt$this->imdbID"]);
            $this->mainRank = array(
                'currentRank' => $data->title->meterRanking->currentRank ?? null,
                'changeDirection' => $data->title->meterRanking->rankChange->changeDirection ?? null,
                'difference' => $data->title->meterRanking->rankChange->difference ?? null
            );
        }
        return $this->mainRank;
    }

    #----------------------------------------------------------[ FAQ ]---
    /**
     * Get movie frequently asked questions, it includes questions with and without answer
     * @note include or exclude spoiler is set in config $includeSpoiler
     * @return array
     *     [0] array
     *          [question]      string|null
     *          [answer]        string|null
     *          [isSpoiler]     bool
     */
    public function faq(): array
    {
        if (empty($this->faqs)) {
            $filter = $this->config->includeSpoiler === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
            $query = <<<EOF
question {
  plainText
}
answer {
  plainText
}
isSpoiler
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "Faq",
                "faqs",
                "title",
                $query,
                $filter
            );
            foreach ($data as $edge) {
                $this->faqs[] = array(
                    'question' => $edge->node->question->plainText ?? null,
                    'answer' => $edge->node->answer->plainText ?? null,
                    'isSpoiler' => $edge->node->isSpoiler ?? false
                );
            }
        }
        return $this->faqs;
    }

    #-------------------------------------------------------[ Recommendations ]---
    /**
     * Get recommended/more like this movies
     * @return array
     *     [0] array
     *          [title]     string|null
     *          [imdbid]    string|null
     *          [rating]    float|0
     *          [img]       string|null
     *          [year]      int|null
     */
    public function recommendation(): array
    {
        if (empty($this->recommendations)) {
            $query = <<<EOF
query Recommendations(\$id: ID!) {
  title(id: \$id) {
    moreLikeThisTitles(first: 12) {
      edges {
        node {
          id
          titleText {
            text
          }
          ratingsSummary {
            aggregateRating
          }
          primaryImage {
            url
            width
            height
          }
          releaseYear {
            year
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Recommendations", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->moreLikeThisTitles->edges)
                && is_array($data->title->moreLikeThisTitles->edges)
                && count($data->title->moreLikeThisTitles->edges) > 0
            ) {
                foreach ($data->title->moreLikeThisTitles->edges as $edge) {
                    $thumb = null;
                    if (!empty($edge->node->primaryImage->url)) {
                        $fullImageWidth = $edge->node->primaryImage->width;
                        $fullImageHeight = $edge->node->primaryImage->height;
                        $newImageWidth = $this->config->recommendationThumbnailWidth;
                        $newImageHeight = $this->config->recommendationThumbnailHeight;
                        $img = str_replace('.jpg', '', $edge->node->primaryImage->url);
                        $parameter = $this->imageFunctions->resultParameter(
                            $fullImageWidth,
                            $fullImageHeight,
                            $newImageWidth,
                            $newImageHeight
                        );
                        $thumb = $img . $parameter;
                    }
                    $this->recommendations[] = array(
                        'title' => $edge->node->titleText->text ?? null,
                        'imdbid' => isset($edge->node->id) ? str_replace('tt', '', $edge->node->id) : null,
                        'rating' => $edge->node->ratingsSummary->aggregateRating ?? null,
                        'img' => $thumb,
                        'year' => $edge->node->releaseYear->year ?? null
                    );
                }
            }
        }
        return $this->recommendations;
    }

    #--------------------------------------------------------[ Language ]---
    /**
     * Get all spoken languages spoken in this title
     * @return array
     *     [0] array
     *          [id]    string|null
     *          [text]  string|null
     */
    public function language(): array
    {
        if (empty($this->languages)) {
            $query = <<<EOF
query Languages(\$id: ID!) {
  title(id: \$id) {
    spokenLanguages {
      spokenLanguages {
        id
        text
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Languages", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->spokenLanguages->spokenLanguages)
                && is_array($data->title->spokenLanguages->spokenLanguages)
                && count($data->title->spokenLanguages->spokenLanguages) > 0
            ) {
                foreach ($data->title->spokenLanguages->spokenLanguages as $language) {
                    if (!empty($language->text)) {
                        $this->languages[] = array(
                            'id' => $language->id ?? null,
                            'text' => $language->text ?? null
                        );
                    }
                }
            }
        }
        return $this->languages;
    }

    #--------------------------------------------------------------[ Genre ]---
    /**
     * Get all genres the movie is registered for
     * @return array
     *     [0] array
     *          [mainGenre] string|null
     *          [subGenre] array
     *              [0] string|null
     *              [1] string|null
     */
    public function genre(): array
    {
        if (empty($this->genres)) {
            $query = <<<EOF
query Genres(\$id: ID!) {
  title(id: \$id) {
    titleGenres {
      genres {
        genre {
          text
        }
        subGenres {
          keyword {
            text {
              text
            }
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Genres", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->titleGenres->genres)
                && is_array($data->title->titleGenres->genres)
                && count($data->title->titleGenres->genres) > 0
            ) {
                foreach ($data->title->titleGenres->genres as $edge) {
                    $subGenres = array();
                    if (
                        isset($edge->subGenres)
                        && is_array($edge->subGenres)
                        && count($edge->subGenres) > 0
                    ) {
                        foreach ($edge->subGenres as $subGenre) {
                            if (!empty($subGenre->keyword->text->text)) {
                                $subGenres[] = ucwords($subGenre->keyword->text->text);
                            }
                        }
                    }
                    $this->genres[] = array(
                        'mainGenre' => $edge->genre->text ?? null,
                        'subGenre' => $subGenres
                    );
                }
            }
        }
        return $this->genres;
    }

    #--------------------------------------------------------[ PlotOutline ]---
    /**
     * Get the plotoutline for the movie
     * @return string
     */
    public function plotoutline(): string
    {
        if (empty($this->mainPlotoutline)) {
            $query = <<<EOF
query PlotOutline(\$id: ID!) {
  title(id: \$id) {
    plot {
      plotText {
        plainText
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "PlotOutline", ["id" => "tt$this->imdbID"]);
            if (!empty($data->title->plot->plotText->plainText)) {
                $this->mainPlotoutline = $data->title->plot->plotText->plainText;
            }
        }
        return $this->mainPlotoutline;
    }

    #--------------------------------------------------------[ Photo ]---
    /**
     * Get the main photo image url for thumbnail or full size
     * @param bool $thumb true: thumbnail (height: 281), false: large (max 1000 pixels)
     * @return string
     */
    public function photo(bool $thumb = true): string
    {
        if (empty($this->mainPoster)) {
            $this->populatePoster();
        }
        if ($thumb) {
            return $this->mainPosterThumb;
        }
        return $this->mainPoster;
    }

    #-------------------------------------------------[ Country ]---
    /**
     * Get country of origin
     * @return array
     *     [0] array
     *          [id]    string|null
     *          [text]  string|null
     */
    public function country(): array
    {
        if (empty($this->countries)) {
            $query = <<<EOF
query Countries(\$id: ID!) {
  title(id: \$id) {
    countriesOfOrigin {
      countries {
        id
        text
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Countries", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->countriesOfOrigin->countries)
                && is_array($data->title->countriesOfOrigin->countries)
                && count($data->title->countriesOfOrigin->countries) > 0
            ) {
                foreach ($data->title->countriesOfOrigin->countries as $country) {
                    if (!empty($country->text)) {
                        $this->countries[] = array(
                            'id' => $country->id ?? null,
                            'text' => $country->text ?? null
                        );
                    }
                }
            }
        }
        return $this->countries;
    }

    #-------------------------------------------------[ Release date ]---
    /**
     * Get all release dates for this title
     * @return array
     *     [0] array
     *          [country]   string|null
     *          [day]       int|null
     *          [month]     int|null
     *          [year]      int|null
     *          [attributes] array
     *              [0] string|null
     */
    public function releaseDate(): array
    {
        if (empty($this->releaseDates)) {
            $query = <<<EOF
country {
  text
}
day
month
year
attributes {
  text
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "ReleaseDates",
                "releaseDates",
                "title",
                $query
            );
            foreach ($data as $edge) {
                $attributes = array();
                if (
                    isset($edge->node->attributes)
                    && is_array($edge->node->attributes)
                    && count($edge->node->attributes) > 0
                ) {
                    foreach ($edge->node->attributes as $attribute) {
                        if (!empty($attribute->text)) {
                            $attributes[] = $attribute->text;
                        }
                    }
                }
                $this->releaseDates[] = array(
                    'country' => $edge->node->country->text ?? null,
                    'day' => $edge->node->day ?? null,
                    'month' => $edge->node->month ?? null,
                    'year' => $edge->node->year ?? null,
                    'attributes' => $attributes
                );
            }
        }
        return $this->releaseDates;
    }

    #------------------------------------------------------------[ Movie AKA ]---
    /**
     * Get movie's alternative names
     * @note The first item in the list will always be the original title
     * @note Ordered Ascending by Country
     * @return array
     *     [0] array
     *          [title]         string|null First element is always orginal title of this title
     *          [country]       string|null First element is always text: Original Title
     *          [countryId]     string|null
     *          [language]      string|null
     *          [languageId]    string|null
     *          [comment] array
     */
    public function alsoknow(): array
    {
        if (empty($this->akas)) {
            $filter = ', sort: {order: ASC by: COUNTRY}';
            $query = <<<EOF
country {
  id
  text
}
text
attributes {
  text
}
language {
  id
  text
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "AlsoKnow",
                "akas",
                "title",
                $query,
                $filter
            );
            if (empty($mainTitleYearMovietype)) {
                $mainTitleYearMovietype = $this->titleYearMovietype();
            }
            $this->akas[] = array(
                'title' => $mainTitleYearMovietype['originalTitle'] ?? null,
                'country' => '(Original Title)',
                'countryId' => null,
                'language' => null,
                'languageId' => null,
                'comment' => null
            );
            foreach ($data as $edge) {
                $comments = array();
                if (
                    isset($edge->node->attributes)
                    && is_array($edge->node->attributes)
                    && count($edge->node->attributes) > 0
                ) {
                    foreach ($edge->node->attributes as $attribute) {
                        if (!empty($attribute->text)) {
                            $comments[] = $attribute->text;
                        }
                    }
                }
                $this->akas[] = array(
                    'title' => $edge->node->text ?? null,
                    'country' => isset($edge->node->country->text) ? ucwords($edge->node->country->text) : 'Unknown',
                    'countryId' => $edge->node->country->id ?? null,
                    'language' => isset($edge->node->language->text) ? ucwords($edge->node->language->text) : null,
                    'languageId' => $edge->node->language->id ?? null,
                    'comment' => $comments
                );
            }
        }
        return $this->akas;
    }

    #-------------------------------------------------------[ MPAA / PG / FSK ]---
    /**
     * Get the MPAA rating / Parental Guidance / Age rating for this title by country
     * @return array
     *     [0] array
     *          [country]   string|null
     *          [rating]    string|null
     *          [comment]   array
     */
    public function mpaa(): array
    {
        if (empty($this->mpaas)) {
            $query = <<<EOF
country {
  text
}
rating
attributes {
  text
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "Mpaa",
                "certificates",
                "title",
                $query
            );
            foreach ($data as $edge) {
                $comments = array();
                if (
                    isset($edge->node->attributes)
                    && is_array($edge->node->attributes)
                    && count($edge->node->attributes) > 0
                ) {
                    foreach ($edge->node->attributes as $attribute) {
                        if (!empty($attribute->text)) {
                            $comments[] = $attribute->text;
                        }
                    }
                }
                $this->mpaas[] = array(
                    'country' => $edge->node->country->text ?? null,
                    'rating' => $edge->node->rating ?? null,
                    'comment' => $comments
                );
            }
        }
        return $this->mpaas;
    }

    #-------------------------------------------------------[ ParentsGuide ]---
    /**
     * Info for parents like Violence, Drugs. Alcohol etc
     * @note include or exclude spoiler is set in config $includeSpoiler
     * @return array
     *      [nudity] array
     *          [severity]              string|null
     *          [severityVotedFor]      int|null
     *          [totalSeverityVotes]    int|null
     *          [guideItems] array
     *              [0] array
     *                  [isSpoiler]     bool
     *                  [guideText]     string
     */
    public function parentsGuide(): array
    {
        $filter = $this->config->includeSpoiler === false ? '(filter: {spoilers: EXCLUDE_SPOILERS})' : '';
        $query = <<<EOF
query ParentsGuide (\$id: ID!) {
  title(id: \$id) {
    parentsGuide {
      categories $filter {
        category {
          id
        }
        severity {
          text
          votedFor
        }
        totalSeverityVotes
        guideItems(first: 9999) {
          edges {
            node {
              isSpoiler
              text {
                plainText
              }
            }
          }
        }
      }
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "ParentsGuide", ["id" => "tt$this->imdbID"]);
        if (
            isset($data->title->parentsGuide->categories)
            && is_array($data->title->parentsGuide->categories)
            && count($data->title->parentsGuide->categories) > 0
        ) {
            foreach ($data->title->parentsGuide->categories as $category) {
                $guideItems = array();
                if (
                    isset($category->guideItems->edges)
                    && is_array($category->guideItems->edges)
                    && count($category->guideItems->edges) > 0
                ) {
                    foreach ($category->guideItems->edges as $edge) {
                        $guideItems[] = array(
                            'isSpoiler' => $edge->node->isSpoiler ?? false,
                            'guideText' => $edge->node->text->plainText ?? null
                        );
                    }
                }
                $categoryId = isset($category->category->id) ? strtolower($category->category->id) : 'unknown';
                $this->parentsGuide[$categoryId] = array(
                    'severity' => $category->severity->text ?? null,
                    'severityVotedFor' => $category->severity->votedFor ?? null,
                    'totalSeverityVotes' => $category->totalSeverityVotes ?? null,
                    'guideItems' => $guideItems
                );
            }
        }
        return $this->parentsGuide;
    }

    #----------------------------------------------[ Top250 ]---
    /**
     * Find the position of a movie or tv show in the top 250
     * @return int (returns 0 if not in top250)
     */
    public function top250(): int
    {
        if ($this->mainTop250 == 0) {
            $query = <<<EOF
query TopRated(\$id: ID!) {
  title(id: \$id) {
    ratingsSummary {
      topRanking {
        rank
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "TopRated", ["id" => "tt$this->imdbID"]);
            if (
                !empty($data->title->ratingsSummary->topRanking->rank)
                && $data->title->ratingsSummary->topRanking->rank <= 250
            ) {
                $this->mainTop250 = (int) $data->title->ratingsSummary->topRanking->rank;
            }
        }
        return $this->mainTop250;
    }

    #----------------------------------------------[ Plot ]---
    /**
     * Get movie plots
     * @note include or exclude spoiler is set in config $includeSpoiler
     * @return array
     *     [0] array
     *          [plot]      string|null
     *          [author]    string|null
     */
    public function plot(): array
    {
        if (empty($this->plot)) {
            $filter = $this->config->includeSpoiler === false ? ',filter:{spoilers:EXCLUDE_SPOILERS}' : '';
            $query = <<<EOF
query Plots(\$id: ID!) {
  title(id: \$id) {
    plots(first: 9999$filter) {
      edges {
        node {
          author
          plotText {
            plainText
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Plots", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->plots->edges)
                && is_array($data->title->plots->edges)
                && count($data->title->plots->edges) > 0
            ) {
                foreach ($data->title->plots->edges as $edge) {
                    if (!empty($edge->node->plotText->plainText)) {
                        $this->plot[] = array(
                            'plot' => $edge->node->plotText->plainText ?? null,
                            'author' => $edge->node->author ?? null
                        );
                    }
                }
            }
        }
        return $this->plot;
    }

    #----------------------------------------------[ Tagline ]---
    /**
     * Get all available taglines for the movie
     * @return array
     *      [0] string
     */
    public function tagline(): array
    {
        if (empty($this->taglines)) {
            $query = <<<EOF
query Taglines(\$id: ID!) {
  title(id: \$id) {
    taglines(first: 9999) {
      edges {
        node {
          text
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Taglines", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->taglines->edges)
                && is_array($data->title->taglines->edges)
                && count($data->title->taglines->edges) > 0
            ) {
                foreach ($data->title->taglines->edges as $edge) {
                    if (!empty($edge->node->text)) {
                        $this->taglines[] = $edge->node->text;
                    }
                }
            }
        }
        return $this->taglines;
    }

    #----------------------------------------------------------------[ PrincipalCredits ]---
    /**
    * Get principalCredits for this title (limited to 3 items per category)
    * @return array
     *     [Director] array
     *          [0] array
     *              [name]      string|null
     *              [imdbid]    string|null
    */
    public function principalCredits(): array
    {
        if (empty($this->creditsPrincipal)) {
            $query = <<<EOF
query PrincipalCredits(\$id: ID!) {
  title(id: \$id) {
    principalCredits {
      credits(limit: 3) {
        name {
          nameText {
            text
          }
          id
        }
        category {
          text
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "PrincipalCredits", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->principalCredits)
                && is_array($data->title->principalCredits)
                && count($data->title->principalCredits) > 0
            ) {
                foreach ($data->title->principalCredits as $value){
                    $category = $value->credits[0]->category->text ?? 'Unknown';
                    if (
                        $category == "Actor"
                        || $category == "Actress"
                    ) {
                        $category = "Star";
                    }
                    $credits = array();
                    if (
                        isset($value->credits)
                        && is_array($value->credits)
                        && count($value->credits) > 0
                    ) {
                        foreach ($value->credits as $credit) {
                            $credits[] = array(
                                'name' => $credit->name->nameText->text ?? null,
                                'imdbid' => isset($credit->name->id) ? str_replace('nm', '', $credit->name->id) : null
                            );
                        }
                    }
                    $this->creditsPrincipal[$category] = $credits;
                }
            }
        }
        return $this->creditsPrincipal;
    }

    #----------------------------------------------------------------[ Cast]---
    /**
     * Get cast members for this title
     * @return array
     *      [0] array
     *          [imdb]          string|null
     *          [name]          string|null
     *          [alias]         string|null
     *          [credited]      bool
     *          [character]     array
     *              [0] string|null
     *          [comment] array
     *          [thumb] string|null
     */
    public function cast(): array
    {
        if (empty($this->creditsCast)) {
            $filter = ', filter:{categories:["cast"]}';
            $query = <<<EOF
name {
  nameText {
    text
  }
  id
  primaryImage {
    url
    width
    height
  }
}
... on Cast {
  characters {
    name
  }
  attributes {
    text
  }
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "CreditQuery",
                "credits",
                "title",
                $query,
                $filter
            );
            foreach ($data as $edge) {
                $castCharacters = array();
                if (
                    isset($edge->node->characters)
                    && is_array($edge->node->characters)
                    && count($edge->node->characters) > 0
                ) {
                    foreach ($edge->node->characters as $character) {
                        if (!empty($character->name)) {
                            $castCharacters[] = $character->name;
                        }
                    }
                }
                $comments = array();
                $nameAlias = null;
                $credited = true;
                if (
                    isset($edge->node->attributes)
                    && is_array($edge->node->attributes)
                    && count($edge->node->attributes) > 0
                ) {
                    foreach ($edge->node->attributes as $attribute) {
                        if (!empty($attribute->text)) {
                            if (strpos($attribute->text, "as ") !== false) {
                                $nameAlias = trim(ltrim($attribute->text, "as"));
                            } elseif (stripos($attribute->text, "uncredited") !== false) {
                                $credited = false;
                            } else {
                                $comments[] = $attribute->text;
                            }
                        }
                    }
                }
                $imgUrl = null;
                if (!empty($edge->node->name->primaryImage->url)) {
                    $fullImageWidth = $edge->node->name->primaryImage->width;
                    $fullImageHeight = $edge->node->name->primaryImage->height;
                    $newImageWidth = $this->config->castThumbnailWidth;
                    $newImageHeight = $this->config->castThumbnailHeight;
                    $img = str_replace('.jpg', '', $edge->node->name->primaryImage->url);
                    $parameter = $this->imageFunctions->resultParameter(
                        $fullImageWidth,
                        $fullImageHeight,
                        $newImageWidth,
                        $newImageHeight
                    );
                    $imgUrl = $img . $parameter;
                }
                $this->creditsCast[] = array(
                    'imdb' => isset($edge->node->name->id) ? str_replace('nm', '', $edge->node->name->id) : null,
                    'name' => $edge->node->name->nameText->text ?? null,
                    'alias' => $nameAlias,
                    'credited' => $credited,
                    'character' => $castCharacters,
                    'comment' => $comments,
                    'thumb' => $imgUrl
                );
            }
        }
        return $this->creditsCast;
    }

    #-------------------------------------------------------------[ Directors ]---
    /**
     * Get the directors of this movie
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function director(): array
    {
        if (empty($this->creditsDirector)) {
            $this->creditsDirector = $this->creditHelper("director");
        }
        return $this->creditsDirector;
    }

    #-------------------------------------------------------------[ Cinematographers ]---
    /**
     * Get the cinematographers of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function cinematographer(): array
    {
        if (empty($this->creditsCinematographer)) {
            $this->creditsCinematographer = $this->creditHelper("cinematographer");
        }
        return $this->creditsCinematographer;
    }

    #---------------------------------------------------------------[ Writers ]---
    /**
     * Get the writers of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function writer(): array
    {
        if (empty($this->creditsWriter)) {
            $this->creditsWriter = $this->creditHelper("writer");
        }
        return $this->creditsWriter;
    }

    #-------------------------------------------------------------[ Producers ]---
    /**
     * Get the producers credits of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function producer(): array
    {
        if (empty($this->creditsProducer)) {
            $this->creditsProducer = $this->creditHelper("producer");
        }
        return $this->creditsProducer;
    }

    #-------------------------------------------------------------[ Composers ]---
    /**
     * Get the composers ("Original Music by...") of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function composer(): array
    {
        if (empty($this->creditsComposer)) {
            $this->creditsComposer = $this->creditHelper("composer");
        }
        return $this->creditsComposer;
    }
    
    #-------------------------------------------------------------[ Stunts ]---
    /**
     * Get the stunts credits of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function stunts(): array
    {
        if (empty($this->creditsStunts)) {
            $this->creditsStunts = $this->creditHelper("stunts");
        }
        return $this->creditsStunts;
    }
    
    #-------------------------------------------------------------[ Thanks ]---
    /**
     * Get the thanks credits of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function thanks(): array
    {
        if (empty($this->creditsThanks)) {
            $this->creditsThanks = $this->creditHelper("thanks");
        }
        return $this->creditsThanks;
    }
    
    #-------------------------------------------------------------[ Visual Effects ]---
    /**
     * Get the Visual Effects credits of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function visualEffects(): array
    {
        if (empty($this->creditsVisualEffects)) {
            $this->creditsVisualEffects = $this->creditHelper("visual_effects");
        }
        return $this->creditsVisualEffects;
    }
    
    #-------------------------------------------------------------[ Special Effects ]---
    /**
     * Get the Special Effects credits of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function specialEffects(): array
    {
        if (empty($this->creditsSpecialEffects)) {
            $this->creditsSpecialEffects = $this->creditHelper("special_effects");
        }
        return $this->creditsSpecialEffects;
    }

    #-------------------------------------------------------------[ voice actor credits ]---
    /**
     * Get the voice actor credits of this title
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    public function voiceActor(): array
    {
        if (empty($this->creditsVoiceActor)) {
            $this->creditsVoiceActor = $this->creditHelper("miscellaneous", "voice actor");
        }
        return $this->creditsVoiceActor;
    }

    #----------------------------------------------------[ CrazyCredits ]---
    /**
     * Get the Crazy Credits of this title
     * @return array
     *      [0] string
     */
    public function crazyCredit(): array
    {
        if (empty($this->crazyCredits)) {
            $query = <<<EOF
text {
  plainText
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "CrazyCredits",
                "crazyCredits",
                "title",
                $query
            );
            foreach ($data as $edge) {
                if (!empty($edge->node->text->plainText)) {
                    $this->crazyCredits[] = preg_replace('/\s\s+/', ' ', $edge->node->text->plainText);
                }
            }
        }
        return $this->crazyCredits;
    }

    #--------------------------------------------------------[ Episodes ]---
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
    public function episode(bool $thumb = true, bool $yearbased = false): array
    {
        if (empty($this->seasonEpisodes)) {
            // Check if season or year based
            $seasonsData = $this->seasonYearCheck($yearbased);
            if ($seasonsData === false) {
                return $this->seasonEpisodes;
            }
            if (
                is_array($seasonsData)
                && count($seasonsData) > 0
            ) {
                foreach ($seasonsData as $seasonsDataEdge) {
                    if (empty($seasonsDataEdge->node->text)) {
                        return $this->seasonEpisodes;
                    }
                    $seasonYear = $seasonsDataEdge->node->text;
                    $filter = $this->buildFilter($seasonYear);
                    if ($seasonYear == "Unknown") { //this is intended capitol
                        $seasonYear = -1;
                    }
                    // Get all episodes
                    $episodesData = $this->graphql->graphQlGetAllEpisodes("tt$this->imdbID", $filter);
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
                        $episodes[] = $episode;
                    }
                    $this->seasonEpisodes[$seasonYear] = $episodes;
                }
            }
        }
        return $this->seasonEpisodes;
    }

    #-----------------------------------------------------------[ IsOngoing TV Series ]---
     /**
     * Can be used to check if this is a still running tv series or ended one
     * @note true: still running tv series, false: ended or not a tv series
     * @return bool
     */
    public function isOngoing(): bool
    {
        $query = <<<EOF
query IsOngoing(\$id: ID!) {
  title(id: \$id) {
    episodes {
      isOngoing
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "IsOngoing", ["id" => "tt$this->imdbID"]);
        if (
            isset($data->title->episodes->isOngoing)
            && is_bool($data->title->episodes->isOngoing)
        ) {
            $this->isOngoing = $data->title->episodes->isOngoing;
        }
        return $this->isOngoing;
    }

    #-----------------------------------------------------------[ Goofs ]---
    /**
     * Get the goofs of this title
     * @note include or exclude spoiler is set in config $includeSpoiler
     * @return array
     *      [factualError] array
     *          [0] array
     *              [content] string|null
     *              [isSpoiler] bool|false
     */
    public function goof(): array
    {
        if (empty($this->goofs)) {
            $filter = $this->config->includeSpoiler === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
            $query = <<<EOF
category {
  id
}
displayableArticle {
  body {
    plainText
  }
}
isSpoiler
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "Goofs",
                "goofs",
                "title",
                $query,
                $filter
            );
            foreach ($data as $edge) {
                $catId = $edge->node->category->id ?? "unknown";
                $catIdSplit = explode('_', $catId);
                $categoryId = '';
                foreach ($catIdSplit as $catIdKey => $catIdItem) {
                    $categoryId .= ucwords($catIdItem);
                }
                $categoryId = lcfirst($categoryId);
                $this->goofs[$categoryId][] = array(
                    'content' => $edge->node->displayableArticle->body->plainText ?? null,
                    'isSpoiler' => $edge->node->isSpoiler ?? false
                );
            }
        }
        return $this->goofs;
    }

    #-----------------------------------------------------------[ Quotes ]---
    /**
     * Get the quotes of this title
     * @return array
     *      [0] array
     *          [0] string
     */
    public function quote(): array
    {
        if (empty($this->quotes)) {
            $query = <<<EOF
displayableArticle {
  body {
    plaidHtml
  }
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "Quotes",
                "quotes",
                "title",
                $query
            );
            foreach ($data as $key => $edge) {
                if (!empty($edge->node->displayableArticle->body->plaidHtml)) {
                    $quoteParts = explode("<li>", $edge->node->displayableArticle->body->plaidHtml);
                    foreach ($quoteParts as $quoteItem) {
                        if (!empty(trim(strip_tags($quoteItem)))) {
                            $this->quotes[$key][] = trim(strip_tags($quoteItem));
                        }
                    }
                }
            }
        }
        return $this->quotes;
    }

    #-----------------------------------------------------------[ Trivia ]---
    /**
     * Get the trivia of this title
     * @note include or exclude spoiler is set in config $includeSpoiler
     * @return array
     *      [uncategorized] array
     *          [0] array
     *              [content]       string|null
     *              [names]         array
     *              [trademark]     string|null
     *              [isSpoiler]     bool|false
     */
    public function trivia(): array
    {
        if (empty($this->trivias)) {
            $filter = $this->config->includeSpoiler === false ? ', filter: {spoilers: EXCLUDE_SPOILERS}' : '';
            $query = <<<EOF
category {
  id
}
displayableArticle {
  body {
    plainText
  }
}
isSpoiler
trademark {
  plainText
}
relatedNames {
  nameText {
    text
  }
  id
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "Trivia",
                "trivia",
                "title",
                $query,
                $filter
            );
            foreach ($data as $edge) {
                $names = array();
                if (
                    isset($edge->node->relatedNames)
                    && is_array($edge->node->relatedNames)
                    && count($edge->node->relatedNames) > 0
                ) {
                    foreach ($edge->node->relatedNames as $name) {
                        $names[] = array(
                            'name' => $name->nameText->text ?? null,
                            'id' => isset($name->id) ? str_replace('nm', '', $name->id) : null
                        );
                    }
                }
                // category Id
                $catId = $edge->node->category->id ?? "unknown";
                $catIdSplit = explode('-', $catId);
                $categoryId = '';
                foreach ($catIdSplit as $catIdKey => $catIdItem) {
                    $categoryId .= ucwords($catIdItem);
                }
                $categoryId = lcfirst($categoryId);
                $this->trivias[$categoryId][] = array(
                    'content' => isset($edge->node->displayableArticle->body->plainText)
                                    ? preg_replace('/\s\s+/', ' ', $edge->node->displayableArticle->body->plainText)
                                    : null,
                    'names' => $names,
                    'trademark' => $edge->node->trademark->plainText ?? null,
                    'isSpoiler' => $edge->node->isSpoiler ?? false
                );
            }
        }
        return $this->trivias;
    }

    #-----------------------------------------------------------[ Soundtrack ]---
    /**
     * Get the soundtracks listing of this title
     * @note [credits]: all credit lines as text, each index one creditline
     * @note [creditSplit]: credits split by type, name, nameId and attribute
     * @note [comment]: if not a credited person, it is considered comment as plain text
     * @return array
     *      [0] array
     *          [soundtrack]  string Dangerous
     *          [credits] array
     *              [0]  string Performed by The Doobie Brothers
     *              [1]  string Written by Patrick Simmons (as Pat Simmons)
     *              [2]  string Published by Soquel Songs and ASCAP
     *              [3]  string Courtesy of Capitol Records
     *          [creditSplit] array
     *              [creditors] array
     *                  [0] array
     *                      [creditType]  string Written by
     *                      [name]        string Patrick Simmons
     *                      [nameId]      string 2003944
     *                      [attribute]   string as Pat Simmons
     *              [comment] array
     *                  [0]  string Courtesy of Capitol Records
     */
    public function soundtrack(): array
    {
        if (empty($this->soundtracks)) {
            $query = <<<EOF
text
comments {
  plaidHtml
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "Soundtrack",
                "soundtrack",
                "title",
                $query
            );
                foreach ($data as $edge) {
                    $title = isset($edge->node->text) ? trim($edge->node->text) : 'Unknown';
                    $credits = array();
                    $creditComments = array();
                    $crediters = array();
                    if (
                        isset($edge->node->comments)
                        && is_array($edge->node->comments)
                        && count($edge->node->comments) > 0
                    ) {
                    foreach ($edge->node->comments as $comment) {
                        $comment = !empty(trim(strip_tags($comment->plaidHtml))) ? $comment->plaidHtml : null;
                        if (empty($comment)) {
                            continue;
                        }
                        if (stripos($comment, "arrangement with") === false) {
                            // check and replace character :
                            if (($posArrangement = stripos($comment, ":")) !== false) {
                                $comment = substr_replace($comment, " by", $posArrangement, strlen(":"));
                            }
                            if (($posBy = stripos($comment, "by")) !== false) {
                                // split at "by"
                                $creditRaw = substr($comment, $posBy + 2);
                                $creditType = trim(substr($comment, 0, $posBy + 2), "[] ");
                                // replace characters (& and) with , and explode it in array
                                $patterns = array(
                                    '/^.*?\K&amp;(?![^>]*\/\s*a\s*>)/',
                                    '/^.*?\Kand(?![^>]*\/\s*a\s*>)/'
                                );
                                $creditRaw = preg_replace($patterns, ',', $creditRaw);
                                $creditRawParts = explode(",", $creditRaw);
                                $creditRawParts = array_values(array_filter($creditRawParts));
                                // loop $creditRawParts array 
                                foreach ($creditRawParts as $value) {
                                    // check if there is any text after the anchor tag
                                    $attribute = '';
                                    if (($posAttribute = strripos($value, ">")) !== false) {
                                        $valueExtention = trim(substr($value, $posAttribute + 1), ' ()[]"');
                                        if (!empty($valueExtention)) {
                                            $attribute = $valueExtention;
                                        }
                                    }
                                    // get anchor links
                                    libxml_use_internal_errors(true);
                                    $doc = new \DOMDocument();
                                    $doc->loadHTML('<?xml encoding="UTF-8">' . $value);
                                    $anchors = $doc->getElementsByTagName('a');
                                    // check if $anchors contains any <a> records
                                    if ($anchors != null && $anchors->length > 0) {
                                        $href = $anchors->item(0)->attributes->getNamedItem('href')->nodeValue;
                                        $nameId = preg_replace('/[^0-9]+/', '', $href);
                                        $name = trim($anchors->item(0)->nodeValue);
                                    } else {
                                        // no anchor, text only, check if id is present in text form
                                        $nameId = '';
                                        $name = trim($value, "[] ");
                                        if (preg_match('/(nm?\d+)/', $value, $match)) {
                                            $nameId = preg_replace('/[^0-9]+/', '', $match[0]);
                                            $name = '';
                                        }
                                    }
                                    $crediters[] = array(
                                        'creditType' => $creditType,
                                        'name' => $name,
                                        'nameId' => $nameId,
                                        'attribute' => $attribute
                                    );
                                }
                            } else {
                                // no by, treat as comment in plain text
                                $creditComments[] = trim(strip_tags($comment));
                            }
                        } else {
                            // no arrangement with, treat as comment in plain text
                            $creditComments[] = trim(strip_tags($comment));
                        }
                        // add data to $credits as plain text
                        $credits[] = trim(strip_tags($comment));
                    }
                }
                $this->soundtracks[] = array(
                    'soundtrack' => $title,
                    'credits' => $credits,
                    'creditSplit' => array('creditors' => $crediters, 'comment' => $creditComments)
                );
            }
        }
        return $this->soundtracks;
    }

    #-----------------------------------------------------------[ Location ]---
    /**
     * Filming locations of this title
     * @note real: Real filming location, movie: location in the movie
     * @return array
     *      [0] array
     *          [real] string|null
     *          [movie] array
     *              [0] string|null
     */
    public function location(): array
    {
        if (empty($this->locations)) {
            $query = <<<EOF
displayableProperty {
  qualifiersInMarkdownList {
    plainText
  }
  value {
    plainText
  }
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "FilmingLocations",
                "filmingLocations",
                "title",
                $query
            );
            foreach ($data as $edge) {
                $movie = array();
                if (
                    isset($edge->node->displayableProperty->qualifiersInMarkdownList)
                    && is_array($edge->node->displayableProperty->qualifiersInMarkdownList)
                    && count($edge->node->displayableProperty->qualifiersInMarkdownList) > 0
                ) {
                    foreach ($edge->node->displayableProperty->qualifiersInMarkdownList as $attribute) {
                        if (!empty($attribute->plainText)) {
                            $movie[] = $attribute->plainText;
                        }
                    }
                }
                $this->locations[] = array(
                    'real' => $edge->node->displayableProperty->value->plainText ?? null,
                    'movie' => $movie
                );
                
            }
        }
        return $this->locations;
    }

    /**
     * Fetch all company credits
     * @return array by category
     *      [production] array
     *          [0] array
     *              [name]          string|null
     *              [id]            string|null
     *              [country]       string|null
     *              [attribute]     array
     *                  [0] string|null
     *              [year]           int|null
     *              [categoryText]   string|null
     */
    public function companyCredit(): array
    {
        if (empty($this->companyCredit)) {
            $query = <<<EOF
company {
  id
}
displayableProperty {
  value {
    plainText
  }
}
countries(limit: 1) {
  text
}
attributes {
  text
}
yearsInvolved {
  year
}
category {
  id
  text
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                    "tt$this->imdbID",
                    "CompanyCredits",
                    "companyCredits",
                    "title",
                    $query
                );
            foreach ($data as $edge) {
                $categoryId = $edge->node->category->id ?? 'unknown';
                $companyAttribute = array();
                if (
                    isset($edge->node->attributes)
                    && is_array($edge->node->attributes)
                    && count($edge->node->attributes) > 0
                ) {
                    foreach ($edge->node->attributes as $attribute) {
                        $companyAttribute[] = $attribute->text;
                    }
                }
                $this->companyCredit[$categoryId][] = array(
                    'name' => $edge->node->displayableProperty->value->plainText ?? null,
                    'id' => isset($edge->node->company->id)
                        ? str_replace('co', '', $edge->node->company->id )
                        : null,
                    'country' => $edge->node->countries[0]->text ?? null,
                    'attribute' => $companyAttribute,
                    'year' => $edge->node->yearsInvolved->year ?? null,
                    'categoryText' => $edge->node->category->text ?? null
                );
            }
        }
        return $this->companyCredit;
    }

    #-------------------------------------------------------[ Connections ]---
    /**
     * Get connections or references with other titles
     * @return array
     *     [featuredIn] array
     *          [0] array
     *              [titleId]       string|null
     *              [titleName]     string|null
     *              [titleType]     string|null
     *              [year]          int|null
     *              [endYear]       int|null
     *              [seriesName]    string|null
     *              [description]   string|null
     */
    public function connection(): array
    {
        if (empty($this->connections)) {
            $query = <<<EOF
associatedTitle {
  id
  titleText {
    text
  }
  titleType {
    text
  }
  releaseYear {
    year
    endYear
  }
  series {
    series {
      titleText {
        text
      }
    }
  }
}
category {
  id
}
description {
  plainText
}
EOF;
            $edges = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "Connections",
                "connections",
                "title",
                $query
            );
            foreach ($edges as $edge) {
                // category Id
                $catId = $edge->node->category->id ?? 'unknown';
                $catIdSplit = explode('_', $catId);
                $categoryId = '';
                foreach ($catIdSplit as $catIdKey => $catIdItem) {
                    $categoryId .= ucwords($catIdItem);
                }
                $categoryId = lcfirst($categoryId);
                $this->connections[$categoryId][] = array(
                    'titleId' => isset($edge->node->associatedTitle->id)
                        ? str_replace('tt', '', $edge->node->associatedTitle->id)
                        : null,
                    'titleName' => $edge->node->associatedTitle->titleText->text ?? null,
                    'titleType' => $edge->node->associatedTitle->titleType->text ?? null,
                    'year' => $edge->node->associatedTitle->releaseYear->year ?? null,
                    'endYear' => $edge->node->associatedTitle->releaseYear->endYear ?? null,
                    'seriesName' => $edge->node->associatedTitle->series->series->titleText->text ?? null,
                    'description' => $edge->node->description->plainText ?? null
                );
            }
        }
        return $this->connections;
    }

    #-------------------------------------------------------[ External sites ]---
    /**
     * Get external website urls with info of this title, excluding external reviews
     * @return array
     *     [misc] array
     *          [0] array
     *              [label]     string|null
     *              [url]       string|null
     *              [language]  array
     *                  [0] string|null
     */
    public function extSites(): array
    {
        if (empty($this->externalSites)) {
            $query = <<<EOF
label
url
externalLinkCategory {
  id
}
externalLinkLanguages {
  text
}
EOF;
            $filter = ' filter: {excludeCategories: "review"}';
            $edges = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "ExternalSites",
                "externalLinks",
                "title",
                $query,
                $filter
            );
            foreach ($edges as $edge) {
                $language = array();
                if (
                    isset($edge->node->externalLinkLanguages)
                    && is_array($edge->node->externalLinkLanguages)
                    && count($edge->node->externalLinkLanguages) > 0
                ) {
                    foreach ($edge->node->externalLinkLanguages as $lang) {
                        if (!empty($lang->text)) {
                            $language[] = $lang->text;
                        }
                    }
                }
                $categoryId = $edge->node->externalLinkCategory->id ?? 'unknown';
                $this->externalSites[$categoryId][] = array(
                    'label' => $edge->node->label ?? null,
                    'url' => $edge->node->url ?? null,
                    'language' => $language
                );
            }
        }
        return $this->externalSites;
    }

    #-------------------------------------------------------[ productionBudget ]---
    /**
     * Get productionBudget of this title
     * @return array
     *     [amount]     int|null
     *     [currency]   string|null
     */
    public function budget(): array
    {
        if (empty($this->productionBudget)) {
            $query = <<<EOF
query ProductionBudget(\$id: ID!) {
  title(id: \$id) {
    productionBudget {
      budget {
        amount
        currency
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "ProductionBudget", ["id" => "tt$this->imdbID"]);
            if (!empty($data->title->productionBudget->budget->amount)) {
                $this->productionBudget = array(
                    'amount' => $data->title->productionBudget->budget->amount ?? null,
                    'currency' => $data->title->productionBudget->budget->currency ?? null
                );
            }
        }
        return $this->productionBudget;
    }

    #-------------------------------------------------------[ ranked Lifetime Grosses ]---
    /**
     * Get Grosses, ranked by amount of this title
     * @return array
     *     [0] array
     *          [areatype]  string|null
     *          [amount]    int|null
     *          [currency]  string|null
     */
    public function gross(): array
    {
        if (empty($this->grosses)) {
            $query = <<<EOF
query RankedLifetimeGrosses(\$id: ID!) {
  title(id: \$id) {
    rankedLifetimeGrosses(first: 9999) {
      edges {
        node {
          boxOfficeAreaType {
            text
          }
          total {
            amount
            currency
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "RankedLifetimeGrosses", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->rankedLifetimeGrosses->edges)
                && is_array($data->title->rankedLifetimeGrosses->edges)
                && count($data->title->rankedLifetimeGrosses->edges) > 0
            ) {
                foreach ($data->title->rankedLifetimeGrosses->edges as $edge) {
                    $this->grosses[] = array(
                        'areatype' => $edge->node->boxOfficeAreaType->text ?? null,
                        'amount' => edge->node->total->amount ?? null,
                        'currency' => $edge->node->total->currency ?? null
                    );
                }
            }
        }
        return $this->grosses;
    }

    #-------------------------------------------------------[ Interests ]---
    /**
     * Get all interests of this title
     * @note Interests are real and checked to be accurate
     * @return array
     *     [0] array
     *          [interestId]    string in0000095
     *          [displayName]   string Dark Fantasy
     */
    public function interests(): array
    {
        if (empty($this->interests)) {
            if (empty($this->languages)) {
                $this->language();
            }
            if (empty($this->genres)) {
                $this->genre();
            }
            $this->interests = $this->keywordFunctions->getInterestData(
                $this->languages,
                $this->genres
            );
        }
        return $this->interests;
    }

    #-------------------------------------------------------[ Interesting keywords ]---
    /**
     * Get all interesting keywords of this title
     * @note this is a mix of keywords and main genres and an earlier/other alternative for interests()
     * @return array
     *     [0] string Dark Fantasy
     *     [1] string Psychological Horror
     */
    public function interestingKeywords(): array
    {
        if (empty($this->interestKeywords)) {
            if (empty($this->genres)) {
                $this->genre();
            }
            $this->interestKeywords = $this->keywordFunctions->getInterestingKeywordData($this->genres);
        }
        return $this->interestKeywords;
    }

    #-------------------------------------------------------[ Keywords ]---
    /**
     * Get all keywords of this title
     * @return array
     *      [subgenre] array
     *          [0] array
     *              [id]     string|null kw0531435
     *              [text]   string|null zombie horror
     */
    public function keyword(): array
    {
        if (empty($this->keywords)) {
            $this->keywords = $this->keywordFunctions->getKeywords();
        }
        return $this->keywords;
    }

    #-------------------------------------------------------[ Alternate versions ]---
    /**
     * Get the Alternate Versions of this title
     * @return array
     *     [0] string
     */
    public function alternateVersion(): array
    {
        if (empty($this->alternateversions)) {
            $query = <<<EOF
text {
  plainText
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "AlternateVersions",
                "alternateVersions",
                "title",
                $query
            );
            foreach ($data as $edge) {
                if (!empty($edge->node->text->plainText)) {
                    $this->alternateversions[] = $edge->node->text->plainText;
                }
            }
        }
        return $this->alternateversions;
    }

    #-------------------------------------------------[ Photo images ]---
    /**
     * Get title photos image URLs
     * @note thumbUrl thumb height is set in config, width is variable (default: 100px)
     * @note largeUrl quality level 100, max width 1000 pixels
     * @note fullUrl untouched as is url, Warning this can be a very large image!
     * @return array
     *      [0] array
     *          [id]                string rm3498209025
     *          [origImgWidth]      int 1100
     *          [origImgHeight]     int 733
     *          [thumbUrl]          string (e.g. @._V1_QL75_UX151_.jpg)
     *          [largeUrl]          string (e.g. @._V1_QL100_UX1000_.jpg)
     *          [fullUrl]           string (e.g. @._.jpg)
     */
    public function mainphoto(): array
    {
        if (empty($this->mainPhoto)) {
            $amount = $this->config->mainphotoAmount;
            $query = <<<EOF
query MainPhoto(\$id: ID!) {
  title(id: \$id) {
    images(first: $amount) {
      edges {
        node {
          id
          url
          width
          height
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "MainPhoto", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->images->edges)
                && is_array($data->title->images->edges)
                && count($data->title->images->edges) > 0
            ) {
                foreach ($data->title->images->edges as $edge) {
                    if (!empty($edge->node->url)) {
                        $imgUrl = str_replace('.jpg', '', $edge->node->url);
                        $fullImageWidth = $edge->node->width;
                        $fullImageHeight = $edge->node->height;
                        $newImageHeight = $this->config->mainphotoThumbnailHeight;
                        // calculate new width
                        $newImageWidth = $this->imageFunctions->thumbUrlNewWidth(
                            $fullImageWidth,
                            $fullImageHeight,
                            $newImageHeight
                        );
                        $this->mainPhoto[] = array(
                            'id' => $edge->node->id ?? null,
                            'origImgWidth' => $fullImageWidth,
                            'origImgHeight' => $fullImageHeight,
                            'thumbUrl' => $imgUrl . 'QL75_UX' . $newImageWidth . '_.jpg',
                            'largeUrl' => $imgUrl . 'QL100_UX1000_.jpg',
                            'fullUrl' => str_replace('V1_', '', $imgUrl) . '.jpg'
                        );
                    }
                }
            }
        }
        return $this->mainPhoto;
    }

    #-------------------------------------------------[ Video ]---
    /**
     * Get all video URL's including images from videogallery page
     * @see config settings for this method
     * @return array
     *     [Trailer] array
     *          [0] array
     *              [id]            string|null 4030506521
     *              [name]          string|null A Clockwork Orange
     *              [runtime]       int|null 130 (seconds)
     *              [description]   string|null
     *              [titleName]     string|null A Clockwork Orange
     *              [titleYear]     int|null 1971
     *              [playbackUrl]   string|null (this is playable in browser)
     *              [fullPlaybackUrls] array
     *                  [0] array
     *                      [url]           string|null
     *                      [mimeType]      string|null MP4
     *                      [definition]    string|null DEF_SD
     *              [fullPreviewUrls] array
     *                  [0] array
     *                      [url]           string|null
     *                      [mimeType]      string|null M3U8
     *                      [definition]    string|null DEF_AUTO
     *              [imageUrl]      string|null
     */
    public function video(): array
    {
        if (empty($this->videos)) {
            $filter = $this->config->videoIncludeMature === true ? ',filter:{maturityLevel:INCLUDE_MATURE}' : '';
            $query = <<<EOF
query Video(\$id: ID!) {
  title(id: \$id) {
    videoStrip(first:9999$filter) {
      edges {
        node {
          id
          playbackURLs {
            url
            videoMimeType
            videoDefinition
          }
          previewURLs {
            url
            videoMimeType
            videoDefinition
          }
          name {
            value
          }
          runtime {
            value
          }
          contentType {
            displayName {
              value
            }
          }
          description {
            value
          }
          thumbnail {
            url
            width
            height
          }
          primaryTitle {
            titleText {
              text
            }
            releaseYear {
              year
            }
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Video", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->videoStrip->edges)
                && is_array($data->title->videoStrip->edges)
                && count($data->title->videoStrip->edges) > 0
            ) {
                foreach ($data->title->videoStrip->edges as $edge) {
                    if (
                        $this->config->videoContentType == 'trailer'
                        && isset($edge->node->contentType->displayName->value)
                        && $edge->node->contentType->displayName->value !== "Trailer"
                    ) {
                        continue;
                    }
                    // fullPlaybackURLs
                    $fullPlaybackUrl = array();
                    if (
                        isset($edge->node->playbackURLs)
                        && is_array($edge->node->playbackURLs)
                        && count($edge->node->playbackURLs) > 0
                    ) {
                        foreach ($edge->node->playbackURLs as $playbackUrl) {
                            if (!empty($playbackUrl->url)) {
                                $fullPlaybackUrl[] = array(
                                    'url' => $playbackUrl->url ?? null,
                                    'mimeType' => $playbackUrl->videoMimeType ?? null,
                                    'definition' => $playbackUrl->videoDefinition ?? null,
                                );
                            }
                        }
                    }
                    // fullPreviewURLs
                    $fullPreviewUrls = array();
                    if (
                        isset($edge->node->previewURLs)
                        && is_array($edge->node->previewURLs)
                        && count($edge->node->previewURLs) > 0
                    ) {
                        foreach ($edge->node->previewURLs as $previewUrl) {
                            if (!empty($previewUrl->url)) {
                                $fullPreviewUrls[] = array(
                                    'url' => $previewUrl->url ?? null,
                                    'mimeType' => $previewUrl->videoMimeType ?? null,
                                    'definition' => $previewUrl->videoDefinition ?? null,
                                );
                            }
                        }
                    }
                    $categoryId = $edge->node->contentType->displayName->value ?? 'unknown';
                    $thumbUrl = null;
                    if (!empty($edge->node->thumbnail->url)) {
                        $fullImageWidth = $edge->node->thumbnail->width;
                        $fullImageHeight = $edge->node->thumbnail->height;
                        $newImageWidth = $this->config->videoThumbnailWidth;
                        $newImageHeight = $this->config->videoThumbnailHeight;
                        $img = str_replace('.jpg', '', $edge->node->thumbnail->url);
                        $parameter = $this->imageFunctions->resultParameter(
                            $fullImageWidth,
                            $fullImageHeight,
                            $newImageWidth,
                            $newImageHeight
                        );
                        $thumbUrl = $img . $parameter;
                    }
                    $this->videos[$categoryId][] = array(
                        'id' => $edge->node->id ? str_replace('vi', '', $edge->node->id) : null,
                        'name' => $edge->node->name->value ?? null,
                        'runtime' => $edge->node->runtime->value ?? null,
                        'description' => $edge->node->description->value ?? null,
                        'titleName' => $edge->node->primaryTitle->titleText->text ?? null,
                        'titleYear' => $edge->node->primaryTitle->releaseYear->year ?? null,
                        'playbackUrl' => isset($edge->node->id)
                            ? 'https://www.imdb.com/video/' . $edge->node->id. '/'
                            : null,
                        'fullPlaybackUrls' => $fullPlaybackUrl,
                        'fullPreviewUrls' => $fullPreviewUrls,
                        'imageUrl' => $thumbUrl
                    );
                }
            }
        }
        return $this->videos;
    }

    #-------------------------------------------------------[ Prestigious/Main Awards ]---
    /**
     * Get prestigious awards (not including total wins and total nominations)
     * @return array
     *     [award]          string|null
     *     [nominations]    int|null
     *     [wins]           int|null
     */
    public function mainaward(): array
    {
        if (empty($this->mainAwards)) {
            $query = <<<EOF
query MainAward(\$id: ID!) {
  title(id: \$id) {
    prestigiousAwardSummary {
      award {
        text
      }
      nominations
      wins
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "MainAward", ["id" => "tt$this->imdbID"]);
            if (!empty($data->title->prestigiousAwardSummary)) {
                $this->mainAwards = array(
                    'award' => $data->title->prestigiousAwardSummary->award->text ?? null,
                    'nominations' => $data->title->prestigiousAwardSummary->nominations ?? null,
                    'wins' => $data->title->prestigiousAwardSummary->wins ?? null
                );
            }
        }
        return $this->mainAwards;
    }

    #-------------------------------------------------------[ Awards ]---
    /**
     * Get all awards for a title
     * @return array
     *      [ev0000003] array
     *          [0] array
     *              [eventName]        string
     *              [awardYear]        int|null
     *              [awardCategory]    string|null
     *              [awardName]        string|null
     *              [awardPerons] array
     *                  [0] array
     *                      [creditId]              string|null 0000040
     *                      [creditName]            string|null Stanley Kubrick
     *                      [creditNote]            string|null screenplay/director
     *                      [nameFullImageUrl]      string|null max width 1000 pixels
     *                      [nameThumbImageUrl]     string|null 140x207 pixels fixed
     *              [awardNotes]       string|null Based on the novel
     *              [awardOutcome]     string|null Nominee
     *      [total] array
     *          [win] int 12
     *          [nom] int 26
     */
    public function award(): array
    {
        $filter = ', sort: {by: PRESTIGIOUS, order: DESC}';
        if (empty($this->awards)) {
            $query = <<<EOF
award {
  event {
    id
    text
  }
  text
  category {
    text
  }
  eventEdition {
    year
  }
  notes {
    plainText
  }
}
isWinner
awardedEntities {
  ... on AwardedTitles {
    secondaryAwardNames {
      name {
        id
        nameText {
          text
        }
        primaryImage {
          url
          width
          height
        }
      }
      note {
        plainText
      }
    }
  }
}
EOF;
            $data = $this->graphql->graphQlGetAll(
                "tt$this->imdbID",
                "Award",
                "awardNominations",
                "title",
                $query,
                $filter
            );
            $winnerCount = 0;
            $nomineeCount = 0;
            foreach ($data as $edge) {
                $eventId = $edge->node->award->event->id ?? 'unknown';
                $awardIsWinner = $edge->node->isWinner ?? false;
                $conclusion = $awardIsWinner === true ? "Winner" : "Nominee";
                $awardIsWinner === true ? $winnerCount++ : $nomineeCount++;
                //credited persons
                $names = array();
                if (
                    isset($edge->node->awardedEntities->secondaryAwardNames)
                    && is_array($edge->node->awardedEntities->secondaryAwardNames)
                    && count($edge->node->awardedEntities->secondaryAwardNames) > 0
                ) {
                    foreach ($edge->node->awardedEntities->secondaryAwardNames as $creditor) {
                        $nameThumbImageUrl = null;
                        $nameFullImageUrl = null;
                        if (!empty($creditor->name->primaryImage->url)) {
                            $img = str_replace('.jpg', '', $creditor->name->primaryImage->url);
                            $nameFullImageUrl = $img . 'QL100_UX1000_.jpg';
                            $fullImageWidth = $creditor->name->primaryImage->width;
                            $fullImageHeight = $creditor->name->primaryImage->height;
                            $newImageWidth = 140;
                            $newImageHeight = 207;
                            $parameter = $this->imageFunctions->resultParameter(
                                $fullImageWidth,
                                $fullImageHeight,
                                $newImageWidth,
                                $newImageHeight
                            );
                            $nameThumbImageUrl = $img . $parameter;
                        }
                        $names[] = array(
                            'creditId' => isset($creditor->name->id)
                                ? str_replace('nm', '', $creditor->name->id)
                                : null,
                            'creditName' => $creditor->name->nameText->text ?? null,
                            'creditNote' => isset($creditor->note->plainText)
                                ? trim($creditor->note->plainText, " ()")
                                : null,
                            'nameFullImageUrl' => $nameFullImageUrl,
                            'nameThumbImageUrl' => $nameThumbImageUrl
                        );
                    }
                }
                
                $this->awards[$eventId][] = array(
                    'eventName' => $edge->node->award->event->text ?? null,
                    'awardYear' => $edge->node->award->eventEdition->year ?? null,
                    'awardCategory' => $edge->node->award->category->text ?? null,
                    'awardName' => $edge->node->award->text ?? null,
                    'awardNotes' => $edge->node->award->notes->plainText ?? null,
                    'awardPersons' => $names,
                    'awardOutcome' => $conclusion
                );
            }
            $this->awards['total'] = array(
                'win' => $winnerCount,
                'nom' => $nomineeCount
            );
        }
        return $this->awards;
    }

    /**
     * Get movie tech specs for soundMixes, colorations, aspectRatio and cameras
     * @return array categorized by type
     *      [soundMixes] array
     *          [0] array
     *              [type] string|null
     *              [attributes] array
     *                  [0] string
     */
    public function techSpec(): array
    {
        if (empty($this->techSpec)) {
            $query = <<<EOF
query TechSpec(\$id: ID!) {
  title(id: \$id) {
    technicalSpecifications {
      soundMixes {
        items {
          text
          attributes {
            text
          }
        }
      }
      colorations {
        items {
          text
          attributes {
            text
          }
        }
      }
      aspectRatios {
        items {
          aspectRatio
          attributes {
            text
          }
        }
      }
      cameras {
        items {
          camera
          attributes {
            text
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "TechSpec", ["id" => "tt$this->imdbID"]);
            if (isset($data->title->technicalSpecifications)) {
                $dataArray = (array) $data->title->technicalSpecifications;
                if (count($dataArray) > 0) {
                    foreach ($dataArray as $dataArrayIndexKey => $value) {
                        if (
                            isset($value->items)
                            && is_array($value->items)
                            && count($value->items) > 0
                        ) {
                            foreach ($value->items as $item) {
                                $attributes = array();
                                if (
                                    isset($item->attributes)
                                    && is_array($item->attributes)
                                    && count($item->attributes) > 0
                                ) {
                                    foreach ($item->attributes as $attribute) {
                                        if (!empty($attribute->text)) {
                                            $attributes[] = $attribute->text;
                                        }
                                    }
                                }
                                $valueType = null;
                                if (isset($item->text)) {
                                    $valueType = $item->text;
                                } elseif (isset($item->aspectRatio)) {
                                    $valueType = $item->aspectRatio;
                                } elseif (isset($item->camera)) {
                                    $valueType = $item->camera;
                                }
                                $this->techSpec[$dataArrayIndexKey][] = array(
                                    'type' => $valueType,
                                    'attributes' => $attributes
                                );
                            }
                        }
                    }
                }
            }
        }
        return $this->techSpec;
    }

    #----------------------------------------------------------[ Movie Featured Reviews ]---
    /**
     * Get movie featured reviews (max 5 available)
     * @return array
     *      [0] array
     *          [authorNickName]    string|null
     *          [authorRating]      string|null
     *          [summaryText]       string|null
     *          [reviewText]        string|null
     */
    public function featuredReview(): array
    {
        if (empty($this->featuredReviews)) {
            $query = <<<EOF
query Reviews(\$id: ID!) {
  title(id: \$id) {
    featuredReviews(first: 5) {
      edges {
        node {
          summary {
            originalText
          }
          author {
            nickName
          }
          authorRating
          text {
            originalText {
              plainText
            }
          }
          submissionDate
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "Reviews", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->featuredReviews->edges)
                && is_array($data->title->featuredReviews->edges)
                && count($data->title->featuredReviews->edges) > 0
            ) {
                foreach ($data->title->featuredReviews->edges as $edge) {
                    $this->featuredReviews[] = array(
                        'authorNickName' => $edge->node->author->nickName ?? null,
                        'authorRating' => $edge->node->authorRating ?? null,
                        'summaryText' => $edge->node->summary->originalText ?? null,
                        'reviewText' => $edge->node->text->originalText->plainText ?? null,
                        'submissionDate' => $edge->node->submissionDate ?? null
                    );
                }
            }
        }
        return $this->featuredReviews;
    }

    #----------------------------------------------------------[ Movie isAdult ]---
    /**
     * Get adult status of a title
     * @return bool
     */
    public function isAdult(): bool
    {
        if (empty($this->isAdult)) {
            $query = <<<EOF
query Adult(\$id: ID!) {
  title(id: \$id) {
    isAdult
  }
}
EOF;
            $data = $this->graphql->query($query, "Adult", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->isAdult)
                && is_bool($data->title->isAdult)
            ) {
                $this->isAdult = $data->title->isAdult;
            }
        }
        return $this->isAdult;
    }

    #----------------------------------------------------------[ Watch Option ]---
    /**
     * watch options by category for this title
     * @Note: (DEC 2024) Only Amazon providers are returned, no others!
     * @return array
     *      [rent-buy] array
     *          [0] array
     *              [providerId]      string|null amzn1.imdb.w2w.provider.prime_video
     *              [providerName]    string|null Prime Video
     *              [logoUrl]         string|null (PNG!)
     */
    public function watchOption(): array
    {
        if (empty($this->watchOption)) {
            $query = <<<EOF
query WatchOption(\$id: ID!) {
  title(id: \$id) {
    watchOptionsByCategory(limit: 250) {
      categorizedWatchOptionsList {
        categoryName {
          value
        }
        watchOptions(limit: 250) {
          provider {
            id
            name {
              value
            }
            logos {
              icon {
                url
                width
                height
              }
            }
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "WatchOption", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->watchOptionsByCategory->categorizedWatchOptionsList)
                && is_array($data->title->watchOptionsByCategory->categorizedWatchOptionsList)
                && count($data->title->watchOptionsByCategory->categorizedWatchOptionsList) > 0
            ) {
                foreach ($data->title->watchOptionsByCategory->categorizedWatchOptionsList as $item) {
                    $watchOptions = array();
                    $categoryName = $item->categoryName->value
                        ? strtolower(str_replace('/', '-', $item->categoryName->value))
                        : 'unknown';
                    if (
                        isset($item->watchOptions)
                        && is_array($item->watchOptions)
                        && count($item->watchOptions) > 0
                    ) {
                        foreach ($item->watchOptions as $option) {
                            $logoUrl = null;
                            if (!empty($option->provider->logos->icon->url)) {
                                $img = str_replace('.png', '', $option->provider->logos->icon->url);
                                $logoUrl = $img . 'QL100_UX250_.png';
                            }
                            $watchOptions[] = array(
                                'providerId' => $option->provider->id ?? null,
                                'providerName' => $option->provider->name->value ?? null,
                                'logoUrl' => $logoUrl
                            );
                        }
                    }
                    $this->watchOption[$categoryName] = $watchOptions;
                }
            }
        }
        return $this->watchOption;
    }

    #----------------------------------------------------------[ Production Status ]---
    /**
     * Get current production status of a title e.g. Released, In Development, Pre-Production, Complete, Production etc
     * @return string
     */
    public function productionStatus(): string
    {
        if (empty($this->status)) {
            $query = <<<EOF
query ProductionStatus(\$id: ID!) {
  title(id: \$id) {
    productionStatus {
      currentProductionStage {
        text
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "ProductionStatus", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->productionStatus->currentProductionStage->text)
                && is_string($data->title->productionStatus->currentProductionStage->text)
            ) {
                $this->status = $data->title->productionStatus->currentProductionStage->text;
            }
        }
        return $this->status;
    }

    #----------------------------------------------------------[ News ]---
    /**
     * Get news items about this title, max 100 items!
     * @return array
     *      [0] array
     *          [id]                  string|null
     *          [title]               string|null
     *          [author]              string|null
     *          [date]                string|null
     *          [extUrl]              string|null
     *          [extHomepageUrl]      string|null
     *          [extHomepageLabel]    string|null
     *          [textHtml]            string|null (in html)
     *          [textText]            string|null (in text)
     *          [thumbnailUrl]        string|null
     */
    public function news(): array
    {
        if (empty($this->news)) {
            $query = <<<EOF
query News(\$id: ID!) {
  title(id: \$id) {
    news(first: 100) {
      edges {
        node {
          id
          articleTitle {
            plainText
          }
          byline
          date
          externalUrl
          image {
            url
            width
            height
          }
          source {
            description
            homepage {
              label
              url
            }
          }
          text {
            plainText
            plaidHtml
          }
        }
      }
    }
  }
}
EOF;
            $data = $this->graphql->query($query, "News", ["id" => "tt$this->imdbID"]);
            if (
                isset($data->title->news->edges)
                && is_array($data->title->news->edges)
                && count($data->title->news->edges) > 0
            ) {
                foreach ($data->title->news->edges as $edge) {
                    $thumbUrl = null;
                    if (!empty($edge->node->image->url)) {
                        $fullImageWidth = $edge->node->image->width;
                        $fullImageHeight = $edge->node->image->height;
                        $img = str_replace('.jpg', '', $edge->node->image->url);
                        $parameter = $this->imageFunctions->resultParameter(
                            $fullImageWidth,
                            $fullImageHeight,
                            500,
                            281
                        );
                        $thumbUrl = $img . $parameter;
                    }
                    $this->news[] = array(
                        'id' => isset($edge->node->id) ? str_replace('ni', '', $edge->node->id) : null,
                        'title' => $edge->node->articleTitle->plainText ?? null,
                        'author' => $edge->node->byline ?? null,
                        'date' => $edge->node->date ?? null,
                        'extUrl' => $edge->node->externalUrl ?? null,
                        'extHomepageUrl' => $edge->node->source->homepage->url ?? null,
                        'extHomepageLabel' => $edge->node->source->homepage->label ?? null,
                        'textHtml' => $edge->node->text->plaidHtml ?? null,
                        'textText' => $edge->node->text->plainText ?? null,
                        'thumbnailUrl' => $thumbUrl
                    );
                }
            }
        }
        return $this->news;
    }

    #-----------------------------------------[ Helper for photo() ]---
    /**
     * Fetch cover photo (thumbnail and big variant)
     * @return void
     */
    private function populatePoster(): void
    {
        $query = <<<EOF
query Poster(\$id: ID!) {
  title(id: \$id) {
    primaryImage {
      url
      width
      height
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "Poster", ["id" => "tt$this->imdbID"]);
        if (!empty($data->title->primaryImage->url)) {
            $img = str_replace('.jpg', '', $data->title->primaryImage->url);
            // full image
            $this->mainPoster = $img . 'QL100_SX1000_.jpg';
            // thumb image
            if (
                !empty($data->title->primaryImage->width)
                && !empty($data->title->primaryImage->height)
            ) {
                $fullImageWidth = $data->title->primaryImage->width;
                $fullImageHeight = $data->title->primaryImage->height;
                $newImageWidth = $this->config->photoThumbnailWidth;
                $newImageHeight = $this->config->photoThumbnailHeight;
                $parameter = $this->imageFunctions->resultParameter(
                    $fullImageWidth,
                    $fullImageHeight,
                    $newImageWidth,
                    $newImageHeight
                );
                $this->mainPosterThumb = $img . $parameter;
            }
        }
    }

    #---------------------------------------------------------------[ helper for crew credits ]---
    /** helper for stunts, thanks, visualEffects, specialEffects, producer,
     *      writer, director, composer, cinematographer, voiceActor
     * @param string $crewCategory like director, composer etc
     * @param string $aditionalType filter type for miscelleanous credits, only "voice actor" is supported
     * @return array
     *      [0] => Array
     *          [imdb]                  string|null
     *          [name]                  string|null
     *          [jobs]                  array
     *          [attributes]            array
     *          [episode]               array
     *              [total]     int|null
     *              [year]      int|null
     *              [endYear]   int|null
     *          [titleFullImageUrl]     string|null
     *          [titleThumbImageUrl]    string|null
     */
    private function creditHelper(string $crewCategory, string $aditionalType = ''): array
    {
        $filter = ', filter: { categories: ["' .$crewCategory . '"] }';
        $output = array();
        $query = <<<EOF
name {
  nameText {
    text
  }
  id
  primaryImage {
    url
    width
    height
  }
}
... on Crew {
  jobs {
    text
  }
  attributes {
    text
  }
  episodeCredits(first: 9999) {
    total
    yearRange {
      year
      endYear
    }
  }
}
EOF;
        $data = $this->graphql->graphQlGetAll(
            "tt$this->imdbID",
            "CreditCrew",
            "credits",
            "title",
            $query,
            $filter
        );
        foreach ($data as $edge) {
            $jobs = array();
            if (
                isset($edge->node->jobs)
                && is_array($edge->node->jobs)
                && count($edge->node->jobs) > 0
            ) {
                foreach ($edge->node->jobs as $value) {
                    if (!empty($value->text)) {
                        $jobs[] = $value->text;
                    }
                }
            }
            // aditionalType "voice actor"
            if ($aditionalType === 'voice actor') {
                foreach ($jobs as $jobKey => $job) {
                    $type = explode(':', $job);
                    if (trim($type[0]) !== $aditionalType) {
                        if ($jobKey === array_key_last($jobs)) {
                            continue 2;
                        } else {
                            continue;
                        }
                    } else {
                        break;
                    }
                }
            }
                $episodes = array();
                if (!empty($edge->node->episodeCredits->total)) {
                    $episodes = array(
                        'total' => $edge->node->episodeCredits->total ?? null,
                        'year' => $edge->node->episodeCredits->yearRange->year ?? null,
                        'endYear' => $edge->node->episodeCredits->yearRange->endYear ?? null
                    );
                }
            $attributes = array();
            if (
                isset($edge->node->attributes)
                && is_array($edge->node->attributes)
                && count($edge->node->attributes) > 0
            ) {
                foreach ($edge->node->attributes as $attribute) {
                    if (!empty($attribute->text)) {
                        $attributes[] = $attribute->text;
                    }
                }
            }
            $nameThumbImageUrl = null;
            $nameFullImageUrl = null;
            if (!empty($edge->node->name->primaryImage->url)) {
                $img = str_replace('.jpg', '', $edge->node->name->primaryImage->url);
                $nameFullImageUrl = $img . 'QL100_UX1000_.jpg';
                $fullImageWidth = $edge->node->name->primaryImage->width;
                $fullImageHeight = $edge->node->name->primaryImage->height;
                $newImageWidth = 140;
                $newImageHeight = 207;
                $parameter = $this->imageFunctions->resultParameter(
                    $fullImageWidth,
                    $fullImageHeight,
                    $newImageWidth,
                    $newImageHeight
                );
                $nameThumbImageUrl = $img . $parameter;
            }
            $output[] = array(
                'imdb' => isset($edge->node->name->id) ? str_replace('nm', '', $edge->node->name->id) : null,
                'name' => $edge->node->name->nameText->text ?? null,
                'jobs' => $jobs,
                'attributes' => $attributes,
                'episode' => $episodes,
                'titleFullImageUrl' =>$nameFullImageUrl,
                'titleThumbImageUrl' => $nameThumbImageUrl
            );
        }
        return $output;
    }

    #----------------------------------------------------------[ Helper for Episode() build filter ]---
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

    #----------------------------------------------------------[ Helper for Episode() Season or year check ]---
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
        $seasonsData = $this->graphql->query($querySeasons, "Seasons", ["id" => "tt$this->imdbID"]);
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

    #----------------------------------------------------------[ Helper for episode() build date string ]---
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

    #----------------------------------------------------------[ imdbID redirect ]---
    /**
     * Check if imdbid is redirected to another id or not.
     * @note It sometimes happens that imdb redirects an existing id to a new id.
     * @note If user uses search class this check isn't nessecary as the returned results already contain a possible new imdbid
     * @return string|false $titleImdbId (the new redirected imdbId) or false (no redirect)
     */
    public function checkRedirect(): string|false
    {
        $query = <<<EOF
query Redirect(\$id: ID!) {
  title(id: \$id) {
    meta {
      canonicalId
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "Redirect", ["id" => "tt$this->imdbID"]);
        if (isset($data->title->meta->canonicalId) &&
            $data->title->meta->canonicalId != ''
           )
        {
            $titleImdbId = str_replace('tt', '', $data->title->meta->canonicalId);
            if ($titleImdbId  != $this->imdbID) {
                return $titleImdbId;
            } else {
                return false;
            }
        }
        return false;
    }

    #----------------------------------------------------------[ Helper interests() sort by name ]---
    /**
     * Sort by name function for interests()
     * @param array $array input to be sorted
     * @param string $sortOrder "ASC" "DESC"
     * @return array
     */
    public function sortByName(array $array, string $sortOrder): array
    {
        if ($sortOrder == 'DESC') {
            // sort array by date
            usort($array, function($a, $b) {
                $ad = $a['displayName'];
                $bd = $b['displayName'];
                if ($ad == $bd) {
                return 0;
                }
                return $ad > $bd ? -1 : 1;
            });
        } else {
            // sort array by date
            usort($array, function($a, $b) {
                $ad = $a['displayName'];
                $bd = $b['displayName'];
                if ($ad == $bd) {
                return 0;
                }
                return $ad < $bd ? -1 : 1;
            });
        }
        return $array;
    }

}
