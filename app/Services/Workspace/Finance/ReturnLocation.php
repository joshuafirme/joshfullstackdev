<?php

namespace App\Services\Workspace\Finance;

use Illuminate\Http\Request;

class ReturnLocation
{
    public static function for(Request $request): string
    {
        $name = $request->route()?->getName() ?? '';
        if ($request->isMethod('GET') && str_starts_with($name, 'finance.')) {
            return route($name, $request->route()->parameters());
        }
        foreach (['clients', 'contracts', 'billings'] as $resource) {
            if ($name === 'finance.'.$resource.'.store') {
                return route('finance.'.$resource.'.create');
            }
            if (in_array($name, ['finance.'.$resource.'.update', 'finance.'.$resource.'.destroy'], true)) {
                return route('finance.'.$resource.($request->isMethod('DELETE') ? '.show' : '.edit'), $request->route('id'));
            }
        }
        if ($name === 'finance.payments.store') {
            return route('finance.payments.create');
        }
        if (in_array($name, ['finance.payments.allocate', 'finance.payments.void'], true)) {
            return route('finance.payments.show', $request->route('payment'));
        }
        if ($name === 'finance.documents.store') {
            return route('finance.'.$request->route('resource').'.show', $request->route('id'));
        }
        if (in_array($name, ['finance.imports.map', 'finance.imports.confirm'], true)) {
            return route('finance.imports.show', $request->route('import'));
        }

        return route($name === 'finance.imports.store' ? 'finance.imports.index' : 'finance.dashboard');
    }
}
