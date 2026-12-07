<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\WorkshopRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The Ateliers page (sketch 8), edited in the admin.
 */
final class WorkshopController extends AbstractController
{
    #[Route("/ateliers", name: "app_workshops")]
    public function index(WorkshopRepository $workshopRepository): Response
    {
        return $this->render("workshop/index.html.twig", [
            "workshop" => $workshopRepository->get(),
        ]);
    }
}
