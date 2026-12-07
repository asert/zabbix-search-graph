<?php declare(strict_types = 0);

namespace Modules\SearchGraph\Actions;

use API;
use CArrayHelper;
use CControllerResponseData;
use CWebUser;

class Search extends \CControllerSearch {

	protected function doAction() {
		parent::doAction();

		/** @var CControllerResponseData $response */
		$response = $this->getResponse();
		$data = $response->getData();

		$search = trim($this->getInput('search', ''));
		$limit = CWebUser::$data['rows_per_page'];

		$data['graphs'] = [];
		$data['total_graphs_cnt'] = 0;

		if ($search !== '') {
			[$data['graphs'], $data['total_graphs_cnt']] = $this->getGraphsData($search, $limit);
		}

		$new_response = new CControllerResponseData($data);
		$new_response->setTitle(_('Search'));
		$this->setResponse($new_response);
	}

	/**
	 * Gathers graph data, sorts according to search pattern and counts total matches.
	 *
	 * @param string $search
	 * @param int    $limit
	 *
	 * @return array  Returns graphs and total count.
	 */
	protected function getGraphsData(string $search, int $limit): array {
		$graphs = API::Graph()->get([
			'output' => ['graphid', 'name'],
			'selectHosts' => ['hostid', 'host', 'name', 'status'],
			'search' => ['name' => $search],
			'expandName' => true,
			'templated' => false,
			'searchByAny' => true,
			'sortfield' => 'name',
			'limit' => $limit,
			'preservekeys' => true
		]);

		if (!$graphs) {
			return [[], 0];
		}

		CArrayHelper::sort($graphs, ['name']);
		$graphs = CArrayHelper::sortByPattern($graphs, 'name', $search, $limit);

		$hostids = [];
		foreach ($graphs as $graph) {
			if (!empty($graph['hosts'])) {
				foreach ($graph['hosts'] as $host) {
					$hostids[$host['hostid']] = true;
				}
			}
		}

		$rw_hosts = [];
		if ($hostids) {
			$rw_hosts = API::Host()->get([
				'output' => [],
				'hostids' => array_keys($hostids),
				'editable' => true,
				'preservekeys' => true
			]);
		}

		foreach ($graphs as &$graph) {
			if (!empty($graph['hosts'])) {
				foreach ($graph['hosts'] as &$host) {
					$host['editable'] = array_key_exists($host['hostid'], $rw_hosts);
				}
				unset($host);
			}
		}
		unset($graph);

		$total_count = API::Graph()->get([
			'countOutput' => true,
			'search' => ['name' => $search],
			'templated' => false,
			'searchByAny' => true
		]);

		return [$graphs, (int) $total_count];
	}
}
