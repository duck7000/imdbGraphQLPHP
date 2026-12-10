<?php

declare(strict_types=1);

#############################################################################
# imdbGraphQLPHP                                ed (github user: duck7000)  #
# written by ed (github user: duck7000)                                     #
# ------------------------------------------------------------------------- #
# This program is free software; you can redistribute and/or modify it      #
# under the terms of the GNU General Public License (see doc/LICENSE)       #
#############################################################################

namespace Imdb;

/**
 * Keyword Search Class
 * @author Ed (github user: duck7000)
 */
class KeywordSearch extends MdbBase
{

    /**
     * Search IMDb for titles matching $keywords
     * @param string $keywords input keywords, ("nihilism" or "sex drugs")
     * @return array
     *      [nihilism] array
     *          [keywordId]     string|null
     *          [totalTitles]   int|null
     *      [referenceToNihilism] array
     *          [keywordId]     string|null
     *          [totalTitles]   int|null
     */
    public function searchKeyword(string $keywords): array
    {
        $results = array();
        // check if $keywords is empty, return empty array
        if (empty(trim($keywords))) {
            return $results;
        }
        $inputKeywords = '"' . trim($keywords) . '"';
        $amount = $this->config->keywordSearchAmount;
        $query = <<<EOF
query SearchKeyword {
  mainSearch(
    first: $amount
    options: {
      searchTerm: $inputKeywords
      type: KEYWORD
      includeAdult: true
    }
  ) {
    edges {
      node {
        entity {
          ... on Keyword {
            id
            text {
              text
            }
            titles(first: 9999) {
              total
            }
          }
        }
      }
    }
  }
}
EOF;
        $data = $this->graphql->query($query, "SearchKeyword");
        if (
            isset($data->mainSearch->edges)
            && is_array($data->mainSearch->edges)
            && count($data->mainSearch->edges) > 0
        ) {
            foreach ($data->mainSearch->edges as $key => $edge) {
                $keywordText = $edge->node->entity->text->text ?? null;
                if (empty($keywordText)) {
                    continue;
                }
                $keywordText = lcfirst(str_replace(' ', '', ucwords($keywordText, ' ')));
                $results[$keywordText] = array(
                    'keywordId' => isset($edge->node->entity->id)
                        ? str_replace('kw', '', $edge->node->entity->id)
                        : null,
                    'totalTitles' => $edge->node->entity->titles->total ?? null
                );
            }
        }
        return $results;
    }

}
