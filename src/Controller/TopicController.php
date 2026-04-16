<?php

namespace App\Controller;

use App\Entity\Topic;
use App\Form\TopicType;
use App\Repository\TopicRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/topics')]
#[IsGranted('ROLE_USER')]
class TopicController extends AbstractController
{
    #[Route('', name: 'app_topic_index')]
    public function index(Request $request, TopicRepository $topicRepository, EntityManagerInterface $entityManager): Response
    {
        $topic = new Topic();
        $form = $this->createForm(TopicType::class, $topic);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($topic);
            $entityManager->flush();

            return $this->redirectToRoute('app_topic_index');
        }

        return $this->render('topic/index.html.twig', [
            'topics' => $topicRepository->findBy([], ['title' => 'ASC']),
            'topicForm' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_topic_edit')]
    public function edit(Topic $topic, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TopicType::class, $topic);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_topic_index');
        }

        return $this->render('topic/edit.html.twig', [
            'topic' => $topic,
            'topicForm' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_topic_delete', methods: ['POST'])]
    public function delete(Topic $topic, Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete_topic_'.$topic->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($topic);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_topic_index');
    }
}
