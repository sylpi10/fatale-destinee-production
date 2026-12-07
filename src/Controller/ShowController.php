<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Show;
use App\Repository\ShowRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ShowController extends AbstractController
{
    #[Route("/spectacles", name: "app_shows")]
    public function index(ShowRepository $showRepository): Response
    {
        return $this->render("show/index.html.twig", [
            "shows" => $showRepository->findPublished(),
        ]);
    }

    #[Route("/spectacles/{slug}", name: "app_show")]
    public function show(
        #[MapEntity(expr: "repository.findOnePublishedBySlug(slug)", message: "Spectacle introuvable.")] Show $show,
        ClockInterface $clock,
    ): Response {
        return $this->render("show/show.html.twig", [
            "show" => $show,
            "past_performances" => $show->getPastPerformances($clock->now()),
        ]);
    }

    // "Espace pro": the photos programmers download for their communication.
    #[Route("/spectacles/{slug}/photos-communication", name: "app_show_press_photos")]
    public function pressPhotos(
        #[MapEntity(expr: "repository.findOnePublishedBySlug(slug)", message: "Spectacle introuvable.")] Show $show,
    ): Response {
        if ([] === $show->getPressPhotos()) {
            throw $this->createNotFoundException("Pas de photo communication pour ce spectacle.");
        }

        return $this->render("show/press_photos.html.twig", ["show" => $show]);
    }

    // "Espace pro": a PDF read in the page, with a download button that stays on screen.
    #[Route(
        "/spectacles/{slug}/{document}",
        name: "app_show_document",
        requirements: ["document" => "dossier-de-diffusion|fiche-technique|fiche-technique-gradins"],
    )]
    public function document(
        #[MapEntity(expr: "repository.findOnePublishedBySlug(slug)", message: "Spectacle introuvable.")] Show $show,
        string $document,
    ): Response {
        $file = $show->getProDocument($document);
        if (null === $file) {
            throw $this->createNotFoundException("Document introuvable.");
        }

        return $this->render("show/document.html.twig", [
            "show" => $show,
            "document" => $file,
        ]);
    }
}
