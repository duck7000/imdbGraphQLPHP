<?php

declare(strict_types=1);

#############################################################################
# imdbGraphQLPHP                             (c) Ed                         #
# written by ed (github user: duck7000)                                     #
# ------------------------------------------------------------------------- #
# This program is free software; you can redistribute and/or modify it      #
# under the terms of the GNU General Public License (see doc/LICENSE)       #
#############################################################################

namespace Imdb;

/**
 * Search for persons on IMDb
 */
class NameSearch extends MdbBase

{
    /**
     * Search IMDb for persons matching $searchTerms
     * @param string $searchTerms e.g. "peter fonda"
     * @return array
     *      [0] array
     *          [id]                    string|null
     *          [name]                  string|null
     *          [knownFor] array
     *              [title]     string|null
     *              [titleYear] int|null
     *          [primaryProfession]     string|null
     */
    public function search(string $searchTerms): array
    {
        $amount = $this->config->nameSearchAmount;
        $results = array();
        $query = <<<EOF
query Search {
  mainSearch(
    first: $amount
    options:{
      searchTerm: "$searchTerms"
      type: NAME
      includeAdult: true
      }
    ) {
    edges {
      node {
        entity {
          ... on Name {
            id
            nameText {
              text
            }
            knownFor(first: 1) {
              edges {
                node{
                  credit {
                    title {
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
            primaryProfessions(limit: 1) {
              category {
                text
              }
            }
          }
        }
      }
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "Search");
        if (!isset($data->mainSearch)) {
            return $results;
        }
        if (
            isset($data->mainSearch->edges)
            && is_array($data->mainSearch->edges)
            && count($data->mainSearch->edges) > 0
        ) {
            foreach ($data->mainSearch->edges as $key => $edge) {
                $creditKnownFor = array(
                    'title' => $edge->node->entity->knownFor->edges[0]->node->credit->title->titleText->text
                        ?? null,
                    'titleYear' => $edge->node->entity->knownFor->edges[0]->node->credit->title->releaseYear->year
                        ?? null
                );
                $results[] = array(
                    'id' => isset($edge->node->entity->id)
                        ? str_replace('nm', '', $edge->node->entity->id)
                        : null,
                    'name' => isset($edge->node->entity->nameText->text)
                        ? $edge->node->entity->nameText->text
                        : null,
                    'knownFor' => $creditKnownFor,
                    'primaryProfession' => isset($edge->node->entity->primaryProfessions[0]->category->text)
                        ? $edge->node->entity->primaryProfessions[0]->category->text
                        : null
                );
            }
        }
        return $results;
    }

}
