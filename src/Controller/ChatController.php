<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\User;
use App\Form\MessageType;
use App\Repository\MessageRepository;
use App\Repository\TopicRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class ChatController extends AbstractController
{
    #[Route('/', name: 'app_chat')]
    #[IsGranted('ROLE_USER')]
    public function index(
        Request $request,
        MessageRepository $messageRepository,
        TopicRepository $topicRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $selectedTopic = null;
        $topicId = $request->query->getInt('topic', 0);
        if ($topicId > 0) {
            $selectedTopic = $topicRepository->find($topicId);
        }

        $message = new Message();
        $form = $this->createForm(MessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }
            if ($selectedTopic === null) {
                $this->addFlash('error', 'Selectionne un topic a gauche avant de publier un message.');

                return $this->redirectToRoute('app_chat');
            }

            $message->setAuthor($user);
            $message->setTopic($selectedTopic);
            $message->setCreatedAt(new \DateTimeImmutable());
            $entityManager->persist($message);
            $entityManager->flush();

            return $this->redirectToRoute('app_chat', $selectedTopic ? ['topic' => $selectedTopic->getId()] : []);
        }

        $messages = $selectedTopic
            ? $messageRepository->findBy(['topic' => $selectedTopic], ['createdAt' => 'DESC'])
            : $messageRepository->findBy([], ['createdAt' => 'DESC']);

        return $this->render('chat/index.html.twig', [
            'messageForm' => $form,
            'messages' => $messages,
            'topics' => $topicRepository->findBy([], ['title' => 'ASC']),
            'selectedTopic' => $selectedTopic,
        ]);
    }
}
