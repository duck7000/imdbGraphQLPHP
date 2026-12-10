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

/**
 * User related stuff on IMDb
 * @author Ed
 */
class User extends MdbBase
{

    protected Image $imageFunctions;
    protected array $watchList = array();
    protected array $favoriteActorsList = array();
    protected array $notInterestedList = array();
    protected array $seenList = array();
    protected array $userListTitles = array();
    protected array $userListPeople = array();

    /**
     * @param string $id IMDb USER ID. e.g. ur285331
     * @param object Config $config OPTIONAL override default config
     * @param object LoggerInterface $logger OPTIONAL override default logger `\Imdb\Logger` with a custom one
     * @param object CacheInterface $cache OPTIONAL override the default cache with any PSR-16 cache.
     */
    public function __construct(string $id, ?Config $config = null, ?LoggerInterface $logger = null, ?CacheInterface $cache = null)
    {
        parent::__construct($config, $logger, $cache);
        $this->setid($id);
        $this->imageFunctions = new Image();
    }

    /**
     * Get public predefind watch_list of a User Id
     * @return array
     *      [id]                    string|null
     *      [name]                  string|null
     *      [createdDate]           string|null
     *      [lastModifiedDate]      string|null
     *      [listTypeId]            string|null
     *      [authorId]              string|null
     *      [authorNickName]        string|null
     *      [items] array
     *          [0] array
     *              [id]                string|null
     *              [title]             string|null
     *              [createdDate]       string|null
     *              [lastModifiedDate]  string|null
     *              [titleType]         string|null
     *              [thumb]             string|null
     */
    public function watch(): array
    {
        $this->watchList = $this->ListHelperPredefind('WATCH_LIST');
        return $this->watchList;
    }

    /**
     * Get public predefind favorite_actors list of a User Id
     * @return array
     *      [id]                    string|null
     *      [name]                  string|null
     *      [createdDate]           string|null
     *      [lastModifiedDate]      string|null
     *      [listTypeId]            string|null
     *      [authorId]              string|null
     *      [authorNickName]        string|null
     *      [items] array
     *          [0] array
     *              [id]                string|null
     *              [title]             string|null
     *              [createdDate]       string|null
     *              [lastModifiedDate]  string|null
     *              [titleType]         string|null
     *              [thumb]             string|null
     */
    public function favoriteActors(): array
    {
        $this->favoriteActorsList = $this->ListHelperPredefind('FAVORITE_ACTORS');
        return $this->favoriteActorsList;
    }

    /**
     * Get public predefind not_interested list of a User Id
     * @return array
     *      [id]                    string|null
     *      [name]                  string|null
     *      [createdDate]           string|null
     *      [lastModifiedDate]      string|null
     *      [listTypeId]            string|null
     *      [authorId]              string|null
     *      [authorNickName]        string|null
     *      [items] array
     *          [0] array
     *              [id]                string|null
     *              [title]             string|null
     *              [createdDate]       string|null
     *              [lastModifiedDate]  string|null
     *              [titleType]         string|null
     *              [thumb]             string|null
     */
    public function notInterested(): array
    {
        $this->notInterestedList = $this->ListHelperPredefind('NOT_INTERESTED');
        return $this->notInterestedList;
    }

    /**
     * Get public predefind seen list of a User Id
     * @return array
     *      [id]                    string|null
     *      [name]                  string|null
     *      [createdDate]           string|null
     *      [lastModifiedDate]      string|null
     *      [listTypeId]            string|null
     *      [authorId]              string|null
     *      [authorNickName]        string|null
     *      [items] array
     *          [0] array
     *              [id]                string|null
     *              [title]             string|null
     *              [createdDate]       string|null
     *              [lastModifiedDate]  string|null
     *              [titleType]         string|null
     *              [thumb]             string|null
     */
    public function seen(): array
    {
        $this->seenList = $this->ListHelperPredefind('SEEN');
        return $this->seenList;
    }

    /**
     * Get public user defined Titles list of a User Id
     * @return array
     *      [0] array
     *          [id]                    string|null
     *          [name]                  string|null
     *          [createdDate]           string|null
     *          [lastModifiedDate]      string|null
     *          [listTypeId]            string|null
     *          [authorId]              string|null
     *          [authorNickName]        string|null
     *          [items] array
     *              [names] array
     *                  [0] array
     *                      [id]                string|null
     *                      [name]              string|null
     *                      [createdDate]       string|null
     *                      [lastModifiedDate]  string|null
     *                      [thumb]             string|null
     *              [titles] array
     *                  [0] array
     *                      [id]                string|null
     *                      [title]             string|null
     *                      [createdDate]       string|null
     *                      [lastModifiedDate]  string|null
     *                      [titleType]         string|null
     *                      [thumb]             string|null
     */
    public function userTitles(): array
    {
        $this->userListTitles = $this->ListHelperUser('TITLES');
        return $this->userListTitles;
    }

    /**
     * Get public user defined People list of a User Id
     * @return array
     *      [0] array
     *          [id]                    string|null
     *          [name]                  string|null
     *          [createdDate]           string|null
     *          [lastModifiedDate]      string|null
     *          [listTypeId]            string|null
     *          [authorId]              string|null
     *          [authorNickName]        string|null
     *          [items] array
     *              [names] array
     *                  [0] array
     *                      [id]                string|null
     *                      [name]              string|null
     *                      [createdDate]       string|null
     *                      [lastModifiedDate]  string|null
     *                      [thumb]             string|null
     *              [titles] array
     *                  [0] array
     *                      [id]                string|null
     *                      [title]             string|null
     *                      [createdDate]       string|null
     *                      [lastModifiedDate]  string|null
     *                      [titleType]         string|null
     *                      [thumb]             string|null
     */
    public function userPeople(): array
    {
        $this->userListPeople = $this->ListHelperUser('PEOPLE');
        return $this->userListPeople;
    }

    #========================================================[ Helper functions ]===
    /**
     * Fetch data for public predefind lists like watchList of a User Id
     * @param string $listClass values: SEEN, NOT_INTERESTED, FAVORITE_THEATRES, FAVORITE_ACTORS, CHECK_INS, WATCH_LIST
     * @return array
     *      [id]                    string|null
     *      [name]                  string|null
     *      [createdDate]           string|null
     *      [lastModifiedDate]      string|null
     *      [listTypeId]            string|null
     *      [authorId]              string|null
     *      [authorNickName]        string|null
     *      [items] array
     *          [0] array
     *              [id]                string|null
     *              [title]             string|null
     *              [createdDate]       string|null
     *              [lastModifiedDate]  string|null
     *              [titleType]         string|null
     *              [thumb]             string|null
     */
    protected function ListHelperPredefind(string $listClass): array
    {
        $results = array();
        $query = <<<EOF
query WatchListPage {
  predefinedList(classType: $listClass userId: "ur$this->imdbID"){
    id
    name {
      originalText
    }
    createdDate
    lastModifiedDate
    listType {
     id
    }
    author {
      userId
      nickName
    }
    items(first:1000) {
      edges {
        node {
          createdDate
          lastModifiedDate
          item {
            ... on Title {
              id
              titleText {
                text
              }
              titleType {
                text
              }
              primaryImage {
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
        $data = $this->graphql->query($query, "WatchListPage", ["id" => "ur$this->imdbID"]);
        $items = array();
        if (
            isset($data->predefinedList->items->edges)
            && is_array($data->predefinedList->items->edges)
        ) {
            foreach ($data->predefinedList->items->edges as $item) {
                $thumb = '';
                if (!empty($item->node->item->primaryImage->url)) {
                    $img = str_replace('.jpg', '', $item->node->item->primaryImage->url);
                    if (
                        !empty($item->node->item->primaryImage->width)
                        && !empty($item->node->item->primaryImage->height)
                    ) {
                        $fullImageWidth = $item->node->item->primaryImage->width;
                        $fullImageHeight = $item->node->item->primaryImage->height;
                        $newImageWidth = $this->config->photoThumbnailWidth;
                        $newImageHeight = $this->config->photoThumbnailHeight;
                        $parameter = $this->imageFunctions->resultParameter(
                            $fullImageWidth,
                            $fullImageHeight,
                            $newImageWidth,
                            $newImageHeight
                        );
                        $thumb = $img . $parameter;
                    }
                }
                $items[] = array(
                    'id' => $item->node->item->id ?? null,
                    'title' => $item->node->item->titleText->text ?? null,
                    'createdDate' => $item->node->createdDate ?? null,
                    'lastModifiedDate' => $item->node->lastModifiedDate ?? null,
                    'titleType' => $item->node->item->titleType->text ?? null,
                    'thumb' => $thumb
                );
            }
            $results = array(
                'id' => $data->predefinedList->id ?? null,
                'name' => $data->predefinedList->name->originalText ?? null,
                'createdDate' => $data->predefinedList->createdDate ?? null,
                'lastModifiedDate' => $data->predefinedList->lastModifiedDate ?? null,
                'listTypeId' => $data->predefinedList->listType->id ?? null,
                'authorId' => $data->predefinedList->author->userId ?? null,
                'authorNickName' => $data->predefinedList->author->nickName ?? null,
                'items' => $items
            );
        }
        return $results;
    }

    /**
     * Fetch data for public user made lists of a User Id
     * @param string $listElementType values: TITLES, PEOPLE, VIDEOS, IMAGES, GALLERIES
     * @return array
     *      [0] array
     *          [id]                    string|null
     *          [name]                  string|null
     *          [createdDate]           string|null
     *          [lastModifiedDate]      string|null
     *          [listTypeId]            string|null
     *          [authorId]              string|null
     *          [authorNickName]        string|null
     *          [items] array
     *              [names] array
     *                  [0] array
     *                      [id]                string|null
     *                      [name]              string|null
     *                      [createdDate]       string|null
     *                      [lastModifiedDate]  string|null
     *                      [thumb]             string|null
     *              [titles] array
     *                  [0] array
     *                      [id]                string|null
     *                      [title]             string|null
     *                      [createdDate]       string|null
     *                      [lastModifiedDate]  string|null
     *                      [titleType]         string|null
     *                      [thumb]             string|null
     */
    protected function ListHelperUser(string $listElementType): array
    {
        $userResults = array();
        $query = <<<EOF
query UserList {
  lists(
    first: 1000
    listOwnerUserId: "ur$this->imdbID"
    filter:{
      classTypes: LIST
      listElementType: $listElementType
    } 
  ) {
    edges{
      node{
        id
        listType {
          id
        }
        author {
          userId
          nickName
        }
        createdDate
        lastModifiedDate
        name {
          originalText
        }
        items (first:9999) {
          edges {
            node {
              createdDate
              lastModifiedDate
              item {
                ... on Title {
                  id
                  titleText {
                    text
                  }
                  titleType {
                    text
                  }
                  primaryImage {
                    url
                    width
                    height
                  }
                }
                ... on Name {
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
              }
            }
          }
        }
      }
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "UserList", ["id" => "ur$this->imdbID"]);
        if (
            isset($data->lists->edges)
            && is_array($data->lists->edges)
            && count($data->lists->edges) > 0
        ) {
            foreach ($data->lists->edges as $item) {
                $userItems = array();
                if (
                    isset($item->node->items->edges)
                    && is_array($item->node->items->edges)
                    && count($item->node->items->edges) > 0
                ) {
                    foreach ($item->node->items->edges as $listItems) {
                        $thumb = '';
                        if (!empty($listItems->node->item->primaryImage->url)) {
                            $img = str_replace('.jpg', '', $listItems->node->item->primaryImage->url);
                            if (
                                !empty($listItems->node->item->primaryImage->width)
                                && !empty($listItems->node->item->primaryImage->height)
                            ) {
                                $fullImageWidth = $listItems->node->item->primaryImage->width;
                                $fullImageHeight = $listItems->node->item->primaryImage->height;
                                $newImageWidth = $this->config->photoThumbnailWidth;
                                $newImageHeight = $this->config->photoThumbnailHeight;
                                $parameter = $this->imageFunctions->resultParameter(
                                    $fullImageWidth,
                                    $fullImageHeight,
                                    $newImageWidth,
                                    $newImageHeight
                                );
                                $thumb = $img . $parameter;
                            }
                        }
                        if ($listElementType === 'PEOPLE') {
                            $userItems['names'][] = array(
                                'id' => $listItems->node->item->id ?? null,
                                'name' => $listItems->node->item->nameText->text ?? null,
                                'createdDate' => $listItems->node->createdDate ?? null,
                                'lastModifiedDate' => $listItems->node->lastModifiedDate ?? null,
                                'thumb' => $thumb
                            );
                        } elseif ($listElementType === 'TITLES') {
                            $userItems['titles'][] = array(
                                'id' => $listItems->node->item->id ?? null,
                                'title' => $listItems->node->item->titleText->text ?? null,
                                'createdDate' => $listItems->node->createdDate ?? null,
                                'lastModifiedDate' => $listItems->node->lastModifiedDate ?? null,
                                'titleType' => $listItems->node->item->titleType->text ?? null,
                                'thumb' => $thumb
                            );
                        }
                    }
                }
                $userResults[] = array(
                    'id' => $item->node->id ?? null,
                    'name' => $item->node->name->originalText ?? null,
                    'createdDate' => $item->node->createdDate ?? null,
                    'lastModifiedDate' => $item->node->lastModifiedDate ?? null,
                    'listTypeId' => $item->node->listType->id ?? null,
                    'authorId' => $item->node->author->userId ?? null,
                    'authorNickName' => $item->node->author->nickName ?? null,
                    'items' => $userItems
                );
            }
        }
        return $userResults;
    }

}
