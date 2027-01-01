<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Controllers\Controller;
use App\Models\Academic\AcaAiQuestion;
use Illuminate\Http\Request;

class AcaAiQuestionController extends Controller
{
    public function index()
    {
        $serialNo = 1;
        // $questionList = AcaAiQuestion::with('parts')
        //     ->orderBy('id', 'ASC')
        //     ->where('deleted_at', NULL)
        //     ->get();
        $questionList = AcaAiQuestion::orderBy('id', 'ASC')
            ->where('deleted_at', NULL)
            ->get();
        return view('admin.academic.aiQuestions.index', compact('serialNo', 'questionList'));
    }

    public function destroy(AcaAiQuestion $aiQuestion)
    {
        $aiQuestion->delete(); // Soft delete

        return redirect()
            ->route('admin.academic.aiQuestions.index')
            ->with('status', 'Question has been deleted successfully!');
    }
}
