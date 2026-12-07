<?php

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\ParkRepository;
use App\Entity\Coaster;
use App\Form\CoasterType;
use App\Repository\CoasterRepository;
use App\Security\Voter\CoasterVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/coaster')]
final class CoasterController extends AbstractController
{
    #[Route(name: 'app_coaster_index', methods: ['GET'])]
    public function index(
        Request $request,
        CoasterRepository $coasterRepository,
        ParkRepository $parkRepository,
        CategoryRepository $categoryRepository
    ): Response {
        $parkId = $request->query->getInt('park') ?: null;
        $categoryId = $request->query->getInt('category') ?: null;
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 5;

        $coasters = $coasterRepository->findFiltered($parkId, $categoryId, $page, $limit);
        $totalPages = (int) ceil(count($coasters) / $limit);

        return $this->render('coaster/index.html.twig', [
            'coasters' => $coasters,
            'parks' => $parkRepository->findBy([], ['name' => 'ASC']),
            'categories' => $categoryRepository->findBy([], ['name' => 'ASC']),
            'selectedPark' => $parkId,
            'selectedCategory' => $categoryId,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    #[Route('/new', name: 'app_coaster_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $coaster = new Coaster();
        $form = $this->createForm(CoasterType::class, $coaster);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $coaster->setAuthor($this->getUser());
            $entityManager->persist($coaster);
            $entityManager->flush();

            return $this->redirectToRoute('app_coaster_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('coaster/new.html.twig', [
            'coaster' => $coaster,
            'form' => $form,
        ]);
    }

        #[Route('/{id}', name: 'app_coaster_show', methods: ['GET'])]
    public function show(Coaster $coaster): Response
    {
        $this->denyAccessUnlessGranted(CoasterVoter::VIEW, $coaster);

        return $this->render('coaster/show.html.twig', [
            'coaster' => $coaster,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_coaster_edit', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function edit(Request $request, Coaster $coaster, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(CoasterVoter::EDIT, $coaster);

        $form = $this->createForm(CoasterType::class, $coaster);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_coaster_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('coaster/edit.html.twig', [
            'coaster' => $coaster,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_coaster_delete', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(Request $request, Coaster $coaster, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$coaster->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($coaster);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_coaster_index', [], Response::HTTP_SEE_OTHER);
    }
}
