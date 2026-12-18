<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Support\OfficialDocument;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Officer: open the Kertas Permohonan KM and the Surat Keputusan of an application */
class DocumentController extends Controller
{
    public function kertas(Application $application): Response
    {
        return OfficialDocument::kertasPermohonan($application, Auth::guard('admin')->user());
    }

    public function letter(Application $application): Response
    {
        return OfficialDocument::decisionLetter($application);
    }
}
